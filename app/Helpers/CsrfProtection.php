<?php

declare(strict_types=1);

namespace App\Helpers;

use Atom\Atom;
use Atom\Exception\ForbiddenException;
use Atom\HttpFoundation\Request;
use Random\Engine\Secure;
use Random\Randomizer;

/**
 * Bezstanowy mechanizm ochrony przed atakami CSRF (Cross-Site Request Forgery).
 */
final readonly class CsrfProtection
{
    private const string TOKEN_KEY = '_csrf_token';

    /**
     * Pobiera aktualny token CSRF z sesji (lub generuje nowy bezpiecznym `Randomizer`).
     */
    public static function getToken(): string
    {
        $token = Atom::$app->session->get(self::TOKEN_KEY);

        if (!\is_string($token) || $token === '') {
            $randomizer = new Randomizer(new Secure());
            $token = \bin2hex($randomizer->getBytes(32));
            Atom::$app->session->set(self::TOKEN_KEY, $token);
        }

        return $token;
    }

    /**
     * Generuje ukryte pole formularza HTML z tokenem CSRF.
     */
    public static function field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . \htmlspecialchars(self::getToken(), \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8') . '">';
    }

    /**
     * Weryfikuje token CSRF z ciała żądania lub nagłówka `X-CSRF-Token`.
     */
    public static function verify(#[\SensitiveParameter] ?string $submittedToken = null, ?Request $request = null): bool
    {
        if ($submittedToken === null) {
            $req = $request ?? (isset(Atom::$app) && isset(Atom::$app->request) ? Atom::$app->request : null);
            if ($req !== null) {
                $headerToken = $req->getHeader('X-CSRF-Token');
                $submittedToken = ($headerToken !== null && $headerToken !== '')
                    ? $headerToken
                    : (string) $req->input('_csrf_token', '');
            } else {
                $submittedToken = '';
            }
        }

        $sessionToken = Atom::$app->session->get(self::TOKEN_KEY);

        if (!\is_string($sessionToken) || $sessionToken === '' || $submittedToken === '') {
            return false;
        }

        return \hash_equals($sessionToken, $submittedToken);
    }

    /**
     * Weryfikuje CSRF i rzuca `ForbiddenException` (403) jeśli token jest nieprawidłowy.
     *
     * @throws ForbiddenException
     */
    public static function verifyOrFail(?Request $request = null): void
    {
        if (!self::verify(null, $request)) {
            if (isset(Atom::$app) && isset(Atom::$app->response)) {
                Atom::$app->response->statusCode(403);
            }
            throw new ForbiddenException('403 Forbidden — Nieprawidłowy token bezpieczeństwa CSRF. Odśwież stronę i spróbuj ponownie.');
        }
    }
}
