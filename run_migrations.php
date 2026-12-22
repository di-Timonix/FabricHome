<?php

declare(strict_types=1);

// Ustawienia zmiennych środowiskowych CLI dla kompatybilności z Atom Framework
$_SERVER['SERVER_ADDR'] = $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST']   ?? 'localhost';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';

use Atom\Atom;
use Atom\DataBase\Database;

// 1. Załaduj autoloader Composer
require_once __DIR__ . '/vendor/autoload.php';

// 2. Inicjalizacja aplikacji Atom
$app = new Atom(__DIR__);
$db = $app->db;
if ($db === null) {
    $dbConfig = $app->config->get('database');
    $dbConfigArr = \is_array($dbConfig) ? $dbConfig : [];
    $driverConfig = \is_array($dbConfigArr['driver'] ?? null) ? $dbConfigArr['driver'] : [];
    $dbClass = Database::resolveWrapperClass($dbConfigArr);
    $db = new $dbClass($app->datetime, [
        ...$driverConfig,
        'uri' => Atom::$ROOT_URI,
        'server_addr' => (string) $_SERVER['SERVER_ADDR'],
    ]);
    $app->db = $db;
}

// 3. Wykonanie migracji natywnym mechanizmem Atom
$applied = $db->getMigrations()->applyMigrations();
echo 'Migracje wykonane pomyślnie (zastosowano: ' . \count($applied) . ").\n";
