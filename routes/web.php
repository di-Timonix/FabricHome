<?php

declare(strict_types=1);

use App\Controllers\HomeController;
use Atom\HttpFoundation\ResponseFormat;
use Atom\Router;

// W kontekście public/index.php używamy $app->router, a w HttpTestCase dostarczonego $router.
$r = isset($router) && $router instanceof Router ? $router : $app->router;

// Strona główna i przełączanie języka
$r->get('/', [HomeController::class, 'index']);
$r->get('/lang/{code}', [HomeController::class, 'changeLang']);

// Natywne API ATPI (czysty JSON + AtpiEnvelope)
$r->group(
    '/atpi',
    static function (Router $r): void {
        $r->get('/health', [HomeController::class, 'health']);

        $r->group('/v1', static function (Router $r): void {
            $r->get('/health', [HomeController::class, 'health']);
        });
    },
    atpi: true,
    format: ResponseFormat::Json,
);
