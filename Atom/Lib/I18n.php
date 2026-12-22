<?php

declare(strict_types=1);

namespace Atom\Lib {

    use Atom\Atom;

    final class I18n
    {
        private static string $lang = 'pl';
        private static array $translations = [];

        public static function init(): void
        {
            $sessionLang = null;
            try {
                if (isset(Atom::$app->session)) {
                    $sessionLang = Atom::$app->session->get('lang');
                }
            } catch (\Throwable $e) {
                $sessionLang = null;
            }

            $cookieLang = $_COOKIE['app_lang'] ?? null;
            
            if ($sessionLang && in_array($sessionLang, ['pl', 'en'], true)) {
                self::$lang = $sessionLang;
            } elseif ($cookieLang && in_array($cookieLang, ['pl', 'en'], true)) {
                self::$lang = $cookieLang;
            } else {
                self::$lang = 'pl';
            }

            self::loadTranslations();
        }

        public static function setLang(string $lang): void
        {
            if (in_array($lang, ['pl', 'en'], true)) {
                self::$lang = $lang;
                try {
                    if (isset(Atom::$app->session)) {
                        Atom::$app->session->set('lang', $lang);
                    }
                } catch (\Throwable $e) {
                    // Ignore
                }
                if (!headers_sent()) {
                    setcookie('app_lang', $lang, time() + 31536000, '/');
                }
                self::loadTranslations();
            }
        }

        public static function getLang(): string
        {
            return self::$lang;
        }

        public static function get(string $key, array $replace = []): string
        {
            if (empty(self::$translations)) {
                self::loadTranslations();
            }

            $translation = self::$translations[$key] ?? $key;

            foreach ($replace as $placeholder => $value) {
                $translation = str_replace(':' . $placeholder, (string)$value, $translation);
            }

            return $translation;
        }

        private static function loadTranslations(): void
        {
            $rootDir = Atom::$ROOT_DIR ?? (dirname(__DIR__, 2) . '/');
            $filePath = $rootDir . 'resources/lang/' . self::$lang . '.php';
            if (file_exists($filePath)) {
                self::$translations = require $filePath;
            } else {
                self::$translations = [];
            }
        }
    }
}

namespace {
    if (!function_exists('__')) {
        function __(string $key, array $replace = []): string
        {
            return \Atom\Lib\I18n::get($key, $replace);
        }
    }
}
