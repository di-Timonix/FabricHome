<?php

declare(strict_types=1);

namespace App\Helpers {

    use Atom\Atom;
    use Atom\HttpFoundation\Request;
    use Atom\HttpFoundation\Response;
    use Time\Duration;

    /**
     * Wielojęzyczność i18n z izolacją per-Fiber / per-Coroutine (Swoole-safe) i buforowaniem w `Atom::$app->ramCache`.
     */
    final class I18n
    {
        private const array SUPPORTED_LANGS = ['pl', 'en'];
        private const string CONTEXT_KEY = 'i18n.lang';
        private const string CACHE_PREFIX = 'i18n_dict:';

        public static function init(?Request $request = null): void
        {
            $sessionLang = null;
            try {
                if (isset(Atom::$app) && isset(Atom::$app->session)) {
                    $sessionLang = Atom::$app->session->get('lang');
                }
            } catch (\Throwable) {
                $sessionLang = null;
            }

            $req = $request ?? (isset(Atom::$app) && isset(Atom::$app->request) ? Atom::$app->request : null);
            $cookieLang = $req?->getCookie('app_lang');

            $resolved = 'pl';
            if (\is_string($sessionLang) && \in_array($sessionLang, self::SUPPORTED_LANGS, true)) {
                $resolved = $sessionLang;
            } elseif (\is_string($cookieLang) && \in_array($cookieLang, self::SUPPORTED_LANGS, true)) {
                $resolved = $cookieLang;
            }

            self::setContextLang($resolved);
            self::loadTranslations($resolved);
        }

        public static function setLang(string $lang, ?Response $response = null): void
        {
            if (!\in_array($lang, self::SUPPORTED_LANGS, true)) {
                return;
            }

            self::setContextLang($lang);

            try {
                if (isset(Atom::$app) && isset(Atom::$app->session)) {
                    Atom::$app->session->set('lang', $lang);
                }
            } catch (\Throwable) {
                // Ignore session errors in stateless mode
            }

            $res = $response ?? (isset(Atom::$app) && isset(Atom::$app->response) ? Atom::$app->response : null);
            $res?->setCookie(
                name: 'app_lang',
                value: $lang,
                expires: \time() + 31_536_000,
                path: '/',
                domain: '',
                secure: true,
                httpOnly: true,
                sameSite: 'Lax',
            );

            self::loadTranslations($lang);
        }

        public static function getLang(): string
        {
            if (isset(Atom::$app) && isset(Atom::$app->async)) {
                $ctxLang = Atom::$app->async->contextGet(self::CONTEXT_KEY);
                if (\is_string($ctxLang) && \in_array($ctxLang, self::SUPPORTED_LANGS, true)) {
                    return $ctxLang;
                }
            }

            try {
                if (isset(Atom::$app) && isset(Atom::$app->session)) {
                    $sessLang = Atom::$app->session->get('lang');
                    if (\is_string($sessLang) && \in_array($sessLang, self::SUPPORTED_LANGS, true)) {
                        return $sessLang;
                    }
                }
            } catch (\Throwable) {
                // Ignore
            }

            return 'pl';
        }

        /**
         * @param array<string, scalar> $replace
         */
        public static function get(string $key, array $replace = []): string
        {
            $lang = self::getLang();
            $translations = self::loadTranslations($lang);
            $translation = $translations[$key] ?? $key;

            foreach ($replace as $placeholder => $value) {
                $translation = \str_replace(':' . $placeholder, (string) $value, $translation);
            }

            return $translation;
        }

        private static function setContextLang(string $lang): void
        {
            if (isset(Atom::$app) && isset(Atom::$app->async)) {
                Atom::$app->async->contextSet(self::CONTEXT_KEY, $lang);
            }
        }

        /**
         * @return array<string, string>
         */
        private static function loadTranslations(string $lang): array
        {
            $cacheKey = self::CACHE_PREFIX . $lang;
            if (isset(Atom::$app) && isset(Atom::$app->ramCache)) {
                $cached = Atom::$app->ramCache->get($cacheKey);
                if (\is_array($cached)) {
                    return $cached;
                }
            }

            $rootDir = isset(Atom::$ROOT_DIR) && Atom::$ROOT_DIR !== '' ? Atom::$ROOT_DIR : (\dirname(__DIR__, 2) . '/');
            $filePath = \rtrim($rootDir, '/\\') . '/resources/lang/' . $lang . '.php';
            $translations = [];

            if (\is_file($filePath)) {
                $loaded = require $filePath;
                if (\is_array($loaded)) {
                    $translations = $loaded;
                }
            }

            if (isset(Atom::$app) && isset(Atom::$app->ramCache) && $translations !== []) {
                Atom::$app->ramCache->set($cacheKey, $translations, Duration::fromMinutes(30));
            }

            return $translations;
        }
    }
}

namespace {
    if (!\function_exists('__')) {
        /**
         * @param array<string, scalar> $replace
         */
        function __(string $key, array $replace = []): string
        {
            return \App\Helpers\I18n::get($key, $replace);
        }
    }
}
