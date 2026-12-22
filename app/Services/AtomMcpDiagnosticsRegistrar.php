<?php

declare(strict_types=1);

namespace App\Services;

use Atom\Atom;
use Atom\Exception\ForbiddenException;
use Atom\Modules\LogStream\LogStream;
use Atom\Modules\McpServer\McpServer;

/**
 * Rejestruje w serwerze MCP (`Atom\Modules\McpServer`) narzędzia i zasoby read-only
 * delegujące wyłącznie do zanonimizowanych zakresów modułu `Atom\Modules\LogStream`.
 */
final readonly class AtomMcpDiagnosticsRegistrar
{
    /**
     * Podpina zanonimizowane narzędzia `atom.logs.*` oraz zasoby `atom://logs/*` do `McpServer`.
     */
    public static function register(Atom $app): void
    {
        $mcp = $app->modul->get('McpServer');
        $logStream = $app->modul->get('LogStream');

        if (
            !$mcp instanceof McpServer
            || !$mcp->isEnabled()
            || !$logStream instanceof LogStream
            || !$logStream->isEnabled()
        ) {
            return;
        }

        $mcp->registerTool(
            name: 'atom.logs.manifest',
            description: 'Return read-only manifest of enabled anonymized log scopes and files.',
            inputSchema: [
                'type' => 'object',
                'properties' => new \stdClass(),
            ],
            handler: static fn(array $args): array => $logStream->buildReadOnlyManifest(),
            requiresWrite: false,
        );

        $mcp->registerTool(
            name: 'atom.logs.read',
            description: 'Read anonymized JSONL agent logs (strictly scoped to agentLogs; raw logs are blocked).',
            inputSchema: [
                'type' => 'object',
                'properties' => [
                    'scope' => ['type' => 'string', 'description' => 'Only agentLogs is permitted.'],
                    'file' => ['type' => 'string', 'description' => 'Optional log filename inside runtime/log/agent.'],
                    'limit' => ['type' => 'integer', 'description' => 'Max lines to return (1-500).'],
                    'offset' => ['type' => 'integer', 'description' => 'Zero-based line offset.'],
                    'contains' => ['type' => 'string', 'description' => 'Case-insensitive substring filter.'],
                ],
            ],
            handler: static function (array $args) use ($logStream): array {
                $requestedScope = isset($args['scope']) && \is_string($args['scope'])
                    ? \trim($args['scope'])
                    : LogStream::SCOPE_AGENT_LOGS;

                if ($requestedScope !== '' && $requestedScope !== LogStream::SCOPE_AGENT_LOGS) {
                    throw new ForbiddenException(
                        "Only anonymized scope 'agentLogs' is permitted via atom.logs.read.",
                    );
                }

                $file = isset($args['file']) && \is_string($args['file']) && \trim($args['file']) !== ''
                    ? \trim($args['file'])
                    : null;
                $limit = \clamp((int) ($args['limit'] ?? 100), 1, 500);
                $offset = \clamp((int) ($args['offset'] ?? 0), 0, 10_000_000);
                $contains = isset($args['contains']) && \is_string($args['contains']) && \trim($args['contains']) !== ''
                    ? \trim($args['contains'])
                    : null;

                $entries = [];
                foreach ($logStream->streamLogLines(LogStream::SCOPE_AGENT_LOGS, $file, $limit, $offset, $contains) as $line) {
                    if (\json_validate($line)) {
                        $decoded = \json_decode($line, true);
                        $entries[] = \is_array($decoded) ? $decoded : $line;
                    } else {
                        $entries[] = $line;
                    }
                }

                return [
                    'readOnly' => true,
                    'scope' => LogStream::SCOPE_AGENT_LOGS,
                    'count' => \count($entries),
                    'offset' => $offset,
                    'limit' => $limit,
                    'entries' => $entries,
                ];
            },
            requiresWrite: false,
        );

        $mcp->registerTool(
            name: 'atom.logs.errors',
            description: 'Return anonymized severity counts and recent warning/error entries.',
            inputSchema: [
                'type' => 'object',
                'properties' => [
                    'maxRecent' => ['type' => 'integer', 'description' => 'Maximum recent entries (1-100).'],
                ],
            ],
            handler: static function (array $args) use ($logStream): array {
                $maxRecent = \clamp((int) ($args['maxRecent'] ?? 25), 1, 100);
                return $logStream->readErrorSummary($maxRecent);
            },
            requiresWrite: false,
        );

        $mcp->registerTool(
            name: 'atom.logs.diagnostics',
            description: 'Return sanitized non-sensitive runtime diagnostics (PHP version, SAPI, memory).',
            inputSchema: [
                'type' => 'object',
                'properties' => new \stdClass(),
            ],
            handler: static fn(array $args): array => $logStream->readSystemDiagnostics(),
            requiresWrite: false,
        );

        $mcp->registerResource(
            uri: 'atom://logs/manifest',
            name: 'Anonymized Log Manifest',
            description: 'Read-only manifest of enabled anonymized log scopes and files.',
            reader: static fn(): array => $logStream->buildReadOnlyManifest(),
        );

        $mcp->registerResource(
            uri: 'atom://logs/errors',
            name: 'Anonymized Error Summary',
            description: 'Bounded anonymized severity summary from recent agent logs.',
            reader: static fn(): array => $logStream->readErrorSummary(25),
        );
    }
}
