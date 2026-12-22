# Rules for Tindex Project

## Workspace Specific Directives
1. **No Test Files in Root**: Never create temporary scripts or test files in the root directory of the project. Any temporary testing scripts or scratch files must strictly be placed inside `runtime/` (or the artifacts scratch directory).
2. **Preserve Atom Core**: Do not modify files in the `Atom/` framework core directory. Place all project helpers, models, and services inside `app/`, `config/`, or `resources/`.
3. **No Deletion of Base Migrations**: Never clear or delete core Atom SQL migration files in `Atom/DataBase/migrations/` (`at0001` - `at0016`). Application migrations belong in `migrations/`.
4. **Do Not Modify Storage Assets Directly**: Never modify compiled/generated assets inside `storage/` (`storage/assets/css/`, `storage/assets/js/`, etc.). Only edit source files inside `resources/` (`resources/css/`, `resources/js/`, `resources/svg/`, `resources/Views/`). Storage assets are auto-generated from `resources/` via `php atom.php minify`.
5. **No Automatic / Live Testing**: Do not execute or create `runtime/run_phpunit.php` or live tests unless specifically requested by the user.

## Latest Atom v3 & PHP 8.6 Standards (Synced from `newatom`)
- **Atom-First (Mandatory)**: Do not modify files in the `Atom/` framework core directory. **Always** inspect and use built-in `Atom\` classes, functions, and methods **first** before writing custom code in `app/`:
  - `Atom\DataBase\Database::table()` (do not invent custom `getTableName()` wrappers)
  - `Atom\DataBase\DbModel` (`findOne`, `findAll`, `streamAll`, `exists`, `count`, `save`)
  - `Atom\Uuid\Uuid` / `Atom\Uuid\UidFactory`
  - `Atom\Security\RateLimiter` / `Atom\Security\PasswordHasher`
  - `Atom\HttpFoundation\Request` (`getClientIp()`, `input()`, `getHeader()`, `getBearerToken()`, `getRawBody()`) & `Atom\HttpFoundation\Response`
  - `Atom\Router` (including `head()`/`put()`/`patch()`/`delete()`/`options()`)
  - `Atom\Async\Async` / `Atom\Async\FiberScheduler` / `Atom\Async\OpenSwooleServer`
  - `Atom\Cron\CronScheduler`
  - `Atom\Dom\Dom`
  - `Atom::$app->ramCache` / `Atom::$app->cache()`
  - `Atom::$app->fileSystem->isReadable()`
  - `Atom\Log\T4LOG` (`Atom::$app->log`)
  - `Atom\Modules\McpServer\McpServer` & `Atom\Modules\LogStream\LogStream`
  - `Atom\Config\DotConfig`
  Only write custom helpers/implementations inside `app/` when a needed function or method is genuinely missing from `Atom/`, and record missing core items in `atomBrakuje.tt` (or core bugs in `atomBlad.tt`) in the project root directory.
- **PHP 8.6 Standards**: Follow all PHP 8.6.0 coding, performance, statelessness, and security standards defined in `.agents/rules/php-86-performance.md` and `GEMINI.md`.
- **No `curl_close()`**: Never use `curl_close()` in PHP code (deprecated in PHP 8.5+ / removed workflow; `CurlHandle` objects are automatically garbage collected).

## Tindex Domain Guardrails (Web Crawler & Indexer)
- **SSRF & Network Safety**: Validate all outbound URLs (`http`/`https` only) and block private, loopback, link-local, and cloud-metadata IP ranges (`127.0.0.0/8`, `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `169.254.0.0/16`, `::1`, `fc00::/7`, `fe80::/10`), including after HTTP redirects.
- **Native URL & DOM Parsing**: Use PHP 8.6 native `Uri\Rfc3986\Uri` / `Uri\WhatWg\Url` for URL parsing/canonicalization and `Atom\Dom\Dom` / `\Dom\HTMLDocument` for HTML parsing.
- **Bounded Streaming & Politeness**: Enforce strict response-size byte limits, redirect caps, `\Time\Duration` timeouts, `robots.txt` compliance, and per-host rate limiting (`Atom\Security\RateLimiter`) with `O(1)` streaming memory usage (`Generator`).
- **Composer on PHP 8.6**: When managing Composer packages on PHP 8.6, pass `--ignore-platform-req=php` if locked Atom core dependencies (`browscap/browscap-php`, `ezyang/htmlpurifier`) still declare upper PHP 8.5 bounds.
