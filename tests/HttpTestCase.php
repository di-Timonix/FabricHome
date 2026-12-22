<?php

declare(strict_types=1);

namespace Tests;

use Atom\Atom;
use Atom\HttpFoundation\Request;
use Atom\HttpFoundation\Response;
use Atom\Router;
use Atom\View;
use Uri\Rfc3986\Uri;

/**
 * Bazowa klasa testów HTTP korzystająca z izolowanych obiektów Request/Response i Atom::$app->handle().
 */
class HttpTestCase extends TestCase
{
    protected ?Response $lastResponse = null;

    /**
     * Symuluje żądanie HTTP GET.
     *
     * @param array<string, mixed> $query
     * @param array<string, string> $headers
     */
    protected function get(string $uri, array $query = [], array $headers = []): string
    {
        return $this->simulateRequest('GET', $uri, $query, $headers);
    }

    /**
     * Symuluje żądanie HTTP POST.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    protected function post(string $uri, array $data = [], array $headers = []): string
    {
        return $this->simulateRequest('POST', $uri, $data, $headers);
    }

    /**
     * Wewnętrzna metoda symulująca cykl życia żądania w kernelu Atom.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    private function simulateRequest(
        string $method,
        string $uri,
        array $data = [],
        array $headers = [],
        ?string $rawBody = null,
    ): string {
        $upperMethod = \strtoupper($method);
        $parsed = Uri::parse($uri);
        $path = $parsed?->getPath() ?: '/';
        $queryString = $parsed?->getQuery() ?? '';

        $queryParams = [];
        if ($queryString !== '') {
            \parse_str($queryString, $queryParams);
        }

        $postParams = [];
        if ($upperMethod === 'GET') {
            $queryParams = \array_merge($queryParams, $data);
        } elseif ($rawBody === null && $data !== []) {
            $postParams = $data;
        }

        $request = Request::fromRequest(
            method: $upperMethod,
            uri: $uri,
            query: $queryParams,
            post: $postParams,
            headers: $headers,
            rawBody: $rawBody,
        );
        $response = Response::createIsolated();
        $this->lastResponse = $response;

        Atom::$app->request = $request;
        Atom::$app->response = $response;

        Atom::$app->view = new class extends View {
            #[\Override]
            public function renderView(string $view, array $params = []): string
            {
                $layoutName = Atom::$app->layout;
                if (Atom::$app->controller !== null) {
                    $layoutName = Atom::$app->controller->layout;
                }
                $viewContent = $this->renderViewOnly($view, $params);
                \ob_start();
                include \rtrim(Atom::$ROOT_DIR, '/\\') . "/resources/Views/Layouts/{$layoutName}.php";
                $layoutContent = (string) \ob_get_clean();

                return \str_replace('{{content}}', $viewContent, $layoutContent);
            }

            #[\Override]
            public function renderViewOnly(string $view, array $params = []): string
            {
                foreach ($params as $key => $value) {
                    $$key = $value;
                }
                \ob_start();
                include \rtrim(Atom::$ROOT_DIR, '/\\') . "/resources/Views/{$view}.php";

                return (string) \ob_get_clean();
            }
        };

        Atom::$app->router = new Router($request, $response);
        $this->reloadRoutes();

        return Atom::$app->handle($request, $response);
    }

    /**
     * Ładuje definicje tras z `routes/web.php` do odizolowanego routera.
     */
    private function reloadRoutes(): void
    {
        $router = Atom::$app->router;
        $routesPath = \rtrim(Atom::$ROOT_DIR, '/\\') . \DIRECTORY_SEPARATOR . 'routes' . \DIRECTORY_SEPARATOR . 'web.php';

        if (\is_file($routesPath)) {
            (static function (Router $router, string $routesPath): void {
                require $routesPath;
            })($router, $routesPath);
        }
    }
}
