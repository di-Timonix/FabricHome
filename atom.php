#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Services\AtomMcpDiagnosticsRegistrar;
use Atom\Atom;
use Atom\Modules\McpServer\McpServer;
use Atom\Terminal\Terminal;

require_once __DIR__ . '/vendor/autoload.php';

/** @var list<string> $argvInput */
$argvInput = isset($_SERVER['argv']) && \is_array($_SERVER['argv'])
    ? \array_values(\array_map(\strval(...), $_SERVER['argv']))
    : ['atom.php'];

if (($argvInput[1] ?? '') === 'mcp:serve') {
    if (!\defined('STDIN') || !\defined('STDOUT')) {
        \fwrite(\STDERR, "STDIO streams are unavailable.\n");
        exit(1);
    }

    $_ENV['APP_NO_DB'] ??= 'true';
    $_ENV['DB_NO_DB'] ??= 'true';
    $_ENV['APP_CONNECTION_INFORMATION'] = 'false';
    $_ENV['APP_BOT_DETECTION'] = 'false';
    \putenv('APP_CONNECTION_INFORMATION=false');
    \putenv('APP_BOT_DETECTION=false');
    $_SERVER['REQUEST_URI'] ??= '/_atom/mcp';
    $_SERVER['REQUEST_METHOD'] ??= 'CLI';
    $_SERVER['REMOTE_ADDR'] ??= '127.0.0.1';
    $_SERVER['HTTP_USER_AGENT'] ??= 'Mozilla/5.0 AtomMcpCli/1.0';

    \ob_start();
    try {
        $app = new Atom(__DIR__);
        AtomMcpDiagnosticsRegistrar::register($app);
        $mcp = $app->modul->get('McpServer');
    } catch (\Throwable $e) {
        if (\ob_get_level() > 0) {
            \ob_end_clean();
        }
        \fwrite(\STDERR, 'MCP boot failed: ' . $e->getMessage() . "\n");
        exit(1);
    }
    if (\ob_get_level() > 0) {
        \ob_end_clean();
    }

    if (!$mcp instanceof McpServer || !$mcp->isEnabled()) {
        \fwrite(\STDERR, "MCP Server is disabled. Enable MODULE_MCP_SERVER=true and MCP_SERVER_ON=true in .env.\n");
        exit(1);
    }

    try {
        $mcp->serveStdio(\STDIN, \STDOUT);
        exit(0);
    } catch (\Throwable $e) {
        \fwrite(\STDERR, 'MCP STDIO error: ' . $e->getMessage() . "\n");
        exit(1);
    }
}

$terminal = Terminal::createConsole(__DIR__);

if (\count($argvInput) <= 1) {
    $exitCode = $terminal->interactive();
} else {
    try {
        $exitCode = $terminal->run($argvInput);
    } catch (\Throwable $e) {
        $terminal->error($e->getMessage());
        $exitCode = 1;
    }
}

exit($exitCode);
