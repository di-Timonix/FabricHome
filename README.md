# Tindex — System Zbierania i Indeksowania Stron WWW

![PHP](https://img.shields.io/badge/PHP-8.6.0+-777BB4.svg?style=flat-square&logo=php)
![Framework](https://img.shields.io/badge/Framework-Atom_v3-38bdf8.svg?style=flat-square)
![Architecture](https://img.shields.io/badge/Architecture-Stateless_%7C_Async_%7C_OpenSwoole-10b981.svg?style=flat-square)

**Tindex** to aplikacja do zbierania (crawling) oraz indeksowania stron internetowych zbudowana na nowoczesnym, bezstanowym rdzeniu **Atom v3** dla **PHP 8.6.0+**.

> **Status projektu:** Środowisko i szkielet aplikacji zostały przygotowane na czystym rdzeniu Atom v3. Moduły kolejkowania URL, crawlera i indeksowania treści zostaną wdrożone w kolejnych etapach.

---

## Docelowy przepływ danych (szkic architektury)

```mermaid
flowchart LR
    API["HTTP / ATPI API"] --> Seed["Kolejka URL / Frontier"]
    Cron["Atom Cron (cron.php)"] --> Seed
    Seed --> Crawler["Worker Crawlera (Async / Guzzle)"]
    Crawler --> Parser["Parser DOM / Metadane (Atom\\Dom)"]
    Parser --> Index["Silnik Indeksowania"]
    Index --> DB[("MySQL / MariaDB")]
    Seed <--> Redis[("Redis Cache / Queue")]
```

---

## Wymagania systemowe

- **PHP**: `>= 8.6.0` (CLI + FPM / FrankenPHP / OpenSwoole)
- **Baza danych**: MySQL `>= 8.0` lub MariaDB `>= 10.6`
- **Redis** *(zalecany)*: sesje, cache rozproszony, rate-limiting, kolejkowanie oraz `Atom\Cron\CronScheduler`
- **Serwer WWW**: Nginx / Apache (`mod_rewrite`) lub OpenSwoole / FrankenPHP
- **Rozszerzenia PHP**: `pdo`, `pdo_mysql`, `curl`, `mbstring`, `openssl`, `json`, `dom`, `fileinfo`

---

## Instalacja i pierwsze uruchomienie

### 1. Konfiguracja środowiska

Skopiuj szablon konfiguracji i uzupełnij dane dostępowe do bazy danych / Redisa:

```bash
cp .env.example .env
```

Minimalne ustawienia w `.env`:

```dotenv
APP_NAME="Tindex"
APP_ENV=development
APP_DEBUG=true
APP_URL=https://tindex.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tindex
DB_USERNAME=root
DB_PASSWORD=
```

Szablon gotowy pod wdrożenie produkcyjne znajduje się w `.env.production`.

### 2. Instalacja zależności Composer

> **Uwaga dla PHP 8.6:** część pakietów zewnętrznych wymaganych przez rdzeń Atom (`browscap/browscap-php`, `ezyang/htmlpurifier`) deklaruje w swoich metadanych wsparcie do PHP 8.5 — dlatego na PHP 8.6 uruchamiaj Composer z flagą `--ignore-platform-req=php`.

```bash
php composer.phar install --optimize-autoloader --ignore-platform-req=php
```

### 3. Migracje bazy danych

Wykonaj migracje rdzenia Atom (`Atom/DataBase/migrations/at0001`–`at0016`) oraz przyszłe migracje aplikacyjne z `migrations/`:

```bash
php run_migrations.php
```

### 4. Kompilacja i minifikacja zasobów statycznych

Wygeneruj zminifikowane pliki CSS i JS z `resources/` do `storage/assets/`:

```bash
php atom.php minify
```

### 5. Harmonogram zadań (Atom Cron)

Podepnij `cron.php` pod systemowy harmonogram (np. co minutę):

```cron
* * * * * /usr/bin/php /sciezka/do/Tindex/cron.php >/dev/null 2>&1
```

Globalny wyłącznik harmonogramu w `.env`: `CRON_ON=false`.

---

## Dostępne punkty końcowe (szkielet startowy)

| Metoda | Ścieżka | Typ | Opis |
| :--- | :--- | :--- | :--- |
| `GET` | `/` | HTML | Strona startowa statusu aplikacji |
| `GET` | `/lang/{code}` | Redirect | Przełączanie języka interfejsu (`pl`, `en`) |
| `GET` | `/atpi/health` | JSON (ATPI) | Diagnostyka gotowości serwisu (`AtpiEnvelope`) |
| `GET` | `/atpi/v1/health` | JSON (ATPI) | Wersjonowany punkt zdrowia API v1 |
| `POST` | `/_atom/mcp` | JSON-RPC | Opcjonalny serwer MCP read-only (gdy `MCP_SERVER_ON=true`) |
| `GET` | `/_atom/logs/stream` | JSON / SSE | Opcjonalny zanonimizowany `LogStream` (gdy `LOG_STREAM_ON=true`) |

---

## Struktura projektu

```text
├── Atom/               # Nienaruszalny rdzeń frameworka Atom v3
├── app/
│   ├── Controllers/    # Kontrolery HTTP i ATPI (HomeController)
│   ├── Helpers/        # Pomocnicze klasy aplikacyjne (I18n, CsrfProtection)
│   ├── Models/         # Modele domenowe aplikacji (gotowe pod crawler i indeks)
│   └── Services/       # Usługi aplikacyjne (AtomMcpDiagnosticsRegistrar)
├── config/             # Centralna konfiguracja aplikacji i modułów Atom v3
├── migrations/         # Migracje SQL/PHP aplikacji Tindex
├── public/             # Publiczny front controller (index.php, .htaccess)
├── resources/
│   ├── Views/          # Szablony widoków i layoutów HTML
│   ├── css/            # Źródłowe arkusze stylów (app.css)
│   ├── js/             # Źródłowe skrypty JS (app.js)
│   ├── lang/           # Słowniki tłumaczeń (pl.php, en.php)
│   ├── font/           # Lokalne fonty (Oxygen)
│   ├── image/          # Ikony i logo
│   └── svg/            # Zasoby SVG (favicon)
├── routes/             # Definicje tras HTTP i ATPI (web.php)
├── runtime/            # Logi, cache, pliki tymczasowe (poza kontrolą wersji)
├── storage/            # Wygenerowane zasoby zminifikowane (storage/assets)
├── tests/
│   ├── Atom/           # Testy jednostkowe i integracyjne rdzenia Atom
│   └── App/            # Testy aplikacji Tindex
├── atom.php            # Konsola CLI Atom (minify, mcp:serve, narzędzia)
├── cron.php            # Punkt wejścia harmonogramu Atom Cron
└── run_migrations.php  # Skrypt uruchamiania migracji bazy danych
```

---

## Zależności projektu

Projekt zachowuje wyłącznie pakiety wymagane przez rdzeń **Atom v3**, komunikację HTTP/Redis pod przyszły crawler oraz narzędzia jakości kodu:

- **Rdzeń Atom v3**: `doctrine/dbal`, `vlucas/phpdotenv`, `symfony/cache`, `symfony/serializer`, `symfony/property-access`, `symfony/uid`, `nesbot/carbon`, `matthiasmullie/minify`, `ezyang/htmlpurifier`, `phpmailer/phpmailer`, `spatie/schema-org`, `minishlink/web-push`, `browscap/browscap-php`, `jaybizzle/crawler-detect`, `whichbrowser/parser`.
- **Sieć i kolejki / cache**: `guzzlehttp/guzzle`, `predis/predis`.
- **Narzędzia deweloperskie (`require-dev`)**: `phpunit/phpunit`, `phpstan/phpstan`, `squizlabs/php_codesniffer`.

---

## Przydatne polecenia

```bash
# Interaktywna konsola CLI Atom
php atom.php

# Minifikacja CSS i JS z resources/ do storage/assets/
php atom.php minify

# Uruchomienie migracji
php run_migrations.php

# Ręczne wywołanie harmonogramu zadań
php cron.php

# Analiza statyczna i styl kodu
vendor/bin/phpstan analyse
vendor/bin/phpcs

# Testy PHPUnit
vendor/bin/phpunit
```

---

## Zasady rozwoju i architektury

1. **Ochrona rdzenia `Atom/`**: nie modyfikuj plików wewnątrz katalogu `Atom/` ani bazowych migracji w `Atom/DataBase/migrations/`. Wszelki kod biznesowy umieszczaj w `app/`, `config/`, `migrations/` i `resources/`.
2. **Atom-First**: przed napisaniem własnego helpera sprawdź natywne komponenty `Atom\` (`Database`, `DbModel`, `Dom`, `Async`, `CronScheduler`, `RateLimiter`, `Uuid`, `T4LOG`, `ramCache`).
3. **Standard PHP 8.6.0+ i bezstanowość**: każdy plik zaczyna się od `declare(strict_types=1);`, klasy są bezstanowe (`final readonly` tam gdzie to możliwe), gotowe na OpenSwoole / FrankenPHP, bez użycia superglobali i przestarzałych funkcji.
4. **Zasoby statyczne**: nigdy nie edytuj ręcznie plików `storage/assets/*.min.*` — edytuj wyłącznie źródła w `resources/` i generuj wynik przez `php atom.php minify`.

---

## Licencja

Projekt udostępniany na licencji opisanej w pliku [LICENSE.md](LICENSE.md).
