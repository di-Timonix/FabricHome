<?php

declare(strict_types=1);

namespace Tests;

use App\Helpers\I18n;
use Atom\Atom;
use PHPUnit\Framework\TestCase as BaseTestCase;

class TestCase extends BaseTestCase
{
    protected ?Atom $app = null;
    protected static ?Atom $sharedApp = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (!\defined('PHPUNIT_RUNNING')) {
            \define('PHPUNIT_RUNNING', true);
        }

        // Mock $_SERVER values for CLI context to prevent missing keys in Request.php
        $_SERVER['REQUEST_URI'] ??= '/';
        $_SERVER['REQUEST_METHOD'] ??= 'GET';
        $_SERVER['REMOTE_ADDR'] ??= '127.0.0.1';
        $_SERVER['HTTP_USER_AGENT'] ??= 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

        if (\session_status() === \PHP_SESSION_NONE && !\headers_sent()) {
            \session_start();
        }

        // Initialize Atom only once per process
        if (self::$sharedApp === null) {
            $_ENV['LOG_CAPTURE_GLOBAL_ERRORS'] = 'false';
            $_ENV['MODULE_ERROR_DEBUGGER'] = 'false';
            \putenv('LOG_CAPTURE_GLOBAL_ERRORS=false');
            \putenv('MODULE_ERROR_DEBUGGER=false');

            $rootDir = \dirname(__DIR__);
            self::$sharedApp = new Atom($rootDir);
        }

        $this->app = self::$sharedApp;
        Atom::$app = self::$sharedApp;

        if (\class_exists(I18n::class)) {
            I18n::init();
        }
    }

    protected function tearDown(): void
    {
        if (\session_status() === \PHP_SESSION_ACTIVE) {
            \session_unset();
        }
        parent::tearDown();
    }
}
