<?php

declare(strict_types=1);

/**
 * Punkt wejścia harmonogramu zadań Tindex (Atom Cron).
 *
 * Przykładowe podpięcie pod systemowy cron (co minutę):
 *   Linux:   * * * * * /usr/bin/php /sciezka/do/Tindex/cron.php >/dev/null 2>&1
 *   Windows: php.exe F:\laragon\www\Tindex\cron.php
 *
 * Wyłącznik globalny: `CRON_ON=false` w `.env`.
 */

if (\PHP_SAPI !== 'cli') {
    \http_response_code(404);
    exit;
}

$_SERVER['SERVER_ADDR'] ??= '127.0.0.1';
$_SERVER['REMOTE_ADDR'] ??= '127.0.0.1';
$_SERVER['HTTP_HOST'] ??= 'localhost';
$_SERVER['REQUEST_URI'] ??= '/';

use Atom\Atom;
use Atom\Cron\CronScheduler;
use Atom\DataBase\Database;

require_once __DIR__ . '/vendor/autoload.php';

$app = new Atom(__DIR__);
if ($app->db === null && $app->isDatabaseEnabled()) {
    $dbConfig = $app->config->get('database');
    $dbConfigArr = \is_array($dbConfig) ? $dbConfig : [];
    $driverConfig = \is_array($dbConfigArr['driver'] ?? null) ? $dbConfigArr['driver'] : [];
    $dbClass = Database::resolveWrapperClass($dbConfigArr);
    $app->db = new $dbClass($app->datetime, [
        ...$driverConfig,
        'uri' => Atom::$ROOT_URI,
        'server_addr' => (string) $_SERVER['SERVER_ADDR'],
    ]);
}

$scheduler = CronScheduler::fromConfig(pdo: $app->db?->pdo, projectRoot: __DIR__);

// Tutaj w kolejnych etapach zostaną zarejestrowane zadania harmonogramu crawlera i indeksowania.

$report = $scheduler->runDue();
$summary = $report->toArray();

echo \json_encode([
    'enabled' => $summary['enabled'],
    'executed' => $summary['executed_tasks'],
    'failed' => $summary['failed_tasks'],
], \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_PRETTY_PRINT) . \PHP_EOL;

exit($report->failedTasks === [] ? 0 : 1);
