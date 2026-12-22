<?php

declare(strict_types=1);

use App\Helpers\I18n;
use App\Services\AtomMcpDiagnosticsRegistrar;
use Atom\Atom;

// Register the Composer autoloader...
require_once __DIR__ . '/../vendor/autoload.php';

$app = new Atom(\dirname(__DIR__));
AtomMcpDiagnosticsRegistrar::register($app);

// Dla czystych żądań API/ATPI/LiveData pomijamy inicjalizację warstwy i18n UI
$requestPath = $app->request->getPath();
$isPureApiRequest = $app->atpi->shouldSkipUiOnBoot($app->request)
    || \str_starts_with($requestPath, '/api/')
    || $requestPath === '/api';

if (!$isPureApiRequest) {
    I18n::init($app->request);
}

// Wczytywanie systemu tras
require_once \dirname(__DIR__) . '/routes/web.php';

$app->run();
