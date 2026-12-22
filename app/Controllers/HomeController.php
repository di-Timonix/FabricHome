<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\I18n;
use Atom\Atom;
use Atom\Controller;
use Atom\HttpFoundation\Request;
use Atom\HttpFoundation\Response;
use Uri\Rfc3986\Uri;

/**
 * Bazowy kontroler startowy aplikacji Tindex (Atom v3).
 */
final class HomeController extends Controller
{
    public function index(Request $request, Response $response): string
    {
        $appCfg = Atom::$app->config->get('app');
        $appName = \is_array($appCfg) && \is_string($appCfg['name'] ?? null)
            ? $appCfg['name']
            : 'Tindex';

        return $this->render('home', [
            'appName' => $appName,
            'lang' => I18n::getLang(),
            'phpVersion' => \PHP_VERSION,
        ]);
    }

    /**
     * Prosty punkt diagnostyczny ATPI potwierdzający gotowość aplikacji.
     *
     * @return array{status: string, service: string, php: string, sapi: string}
     */
    public function health(Request $request, Response $response): array
    {
        $appCfg = Atom::$app->config->get('app');
        $serviceName = \is_array($appCfg) && \is_string($appCfg['name'] ?? null)
            ? $appCfg['name']
            : 'Tindex';

        return [
            'status' => 'ok',
            'service' => $serviceName,
            'php' => \PHP_VERSION,
            'sapi' => \PHP_SAPI,
        ];
    }

    public function changeLang(Request $request, Response $response): string
    {
        $code = (string) ($request->getRouteParam('code') ?? $request->query('code', 'pl'));
        I18n::setLang($code, $response);

        $target = '/';
        $referer = \trim((string) ($request->getHeader('Referer') ?? ''));
        if ($referer !== '') {
            if (\str_starts_with($referer, '/') && !\str_starts_with($referer, '//')) {
                $target = $referer;
            } else {
                $refUri = Uri::parse($referer);
                $reqHost = \strtolower(\trim((string) ($request->getHeader('Host') ?? '')));
                $reqHostOnly = \explode(':', $reqHost)[0];
                $refHost = \strtolower((string) ($refUri?->getHost() ?? ''));

                if ($refHost !== '' && $reqHostOnly !== '' && $refHost === $reqHostOnly) {
                    $path = $refUri?->getPath() ?: '/';
                    $query = $refUri?->getQuery();
                    $target = ($query !== null && $query !== '') ? "{$path}?{$query}" : $path;
                }
            }
        }

        $response->redirect($target);
        return '';
    }
}
