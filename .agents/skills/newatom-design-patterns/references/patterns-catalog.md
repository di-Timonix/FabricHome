# Katalog Nowoczesnych Wzorców Projektowych (`newatom`)

Poniższy katalog dokumentuje konkretne wzorce architektoniczne i projektowe zastosowane w `newatom` (PHP 8.6.0+, ZTS, Swoole/OpenSwoole/FPM, mikrousługi).

---

## 1. Typowanie i Konwersja Danych (`Filter`, `Structure`, `Types`)

- **Value Object Contract (`Atom\Filter\TypeConvertibleInterface`):**
  Obiekty domenowe (np. `Atom\Types\Point`) implementują `fromDatabase(mixed): static`, `fromForm(mixed): static` oraz `toDatabase(): int|float|string|bool|null`.
- **Attribute-Driven Type Caster (`Atom\Filter\TypeCaster` + `Atom\Structure\Cast`):**
  Centralny, bezstanowy konwerter DB <-> PHP <-> Form z cache'em refleksji i obsługą `\Time\Duration`, `\SortDirection`, `BackedEnum`, `Uuid`, `Ulid`, `Point` oraz ~30 typów formatowanych (`email`, `slug`, `phone`, `mac`, `ip_bin`, `ipv4_int`, `gzjson`, `cents`, `money_decimal`, `date_immutable`, `ulid_bin`).
- **Batch Row Mapping & Callback Validation:**
  Mapowanie całych wierszy (`AutoMapped`, `mapRowFromDB()`, `mapRowFromPHP()`) oraz walidacja regułami formatu i callbackami (`RULE_CALLBACK`, `validateWith` w `Atom\Model`).

---

## 2. Bezstratna Obserwowalność i Diagnostyka (`Support`, `PerformanceProfiler`, `TrafficInspector`)

- **Zero-Overhead Probe (`Atom\Support\RuntimeProbeInterface`):**
  W rdzeniu (`Atom`, `Router`, `View`, `Request`, `Response`, `DbModel`) punkty pomiarowe sprawdzają wyłącznie `$probe !== null`. Na produkcji (`null`) narzut wynosi `< 1 ns` (brak alokacji i domknięć).
- **Composite Multiplexer (`Atom\Support\CompositeRuntimeProbe`):**
  Pozwala podpiąć wiele niezależnych sond (`PerformanceProfiler`, `TrafficInspector`) przez `CompositeRuntimeProbe::attach($current, $next)` z limitem slotów (max 16).
- **Dual-Mode Diagnostics:**
  - Tryb deweloperski / AI (`atom.profiler.agent_diagnostics.v1`): analiza N+1 SQL, podział `Atom Core` vs `Client App`, wizualny zrzut `-5/+5` linii (`ErrorDebugger`).
  - Tryb produkcyjny lekki (`timonix.cloud.telemetry.v1`): surowe metryki CPU/RAM/I/O.

---

## 3. Współbieżność Hybrydowa i Cykl Życia (`Async`, `Cron`)

- **Driver Abstraction (`Atom\Async\AsyncDriver` + `Atom\Async\Async`):**
  Jedno API (`run`, `spawn`, `await`, `all`, `allSettled`, `race`, `any`, `map`, `filter`, `batch`, `retry`, `timeout`, `channel`, `semaphore`, `mutex`, `withLock`, `readStreamAsync`, `writeStreamAsync`) działające transparentnie na:
  - `Swoole\Coroutine` / `OpenSwoole\Coroutine` (gdy dostępne),
  - natywnym `FiberScheduler` opartym o `\SplQueue` (ready queue), `\SplPriorityQueue` (nanosekundowe timery `\hrtime(true)`), `\Io\Poll\Context` (`epoll`/`kqueue`/`WSAPoll`) oraz izolowane konteksty `\WeakMap<\Fiber, array>`.
- **Runtime & Response Lifecycle (`RuntimeDetector`, `AsyncEventQueue`):**
  Automatyczna detekcja FPM/FastCGI/FrankenPHP/LiteSpeed/Swoole/OpenSwoole (`RuntimeEngine`, `ResponseExecutionStrategy`) oraz 3-etapowa kolejka zdarzeń (`AsyncQueueStage`):
  - `Timed` (`atTime` z `\Time\Duration`),
  - `BeforeResponse`,
  - `AfterResponse` (wykonanie I/O po wysłaniu odpowiedzi przez `fastcgi_finish_request()` lub poza pętlą odpowiedzi).
- **Unified Cron (`Atom\Cron\CronScheduler` + `CronStoreInterface`):**
  Wymienne magazyny (`Database`, `Redis`, `File`, `Memory`), tryby czasu (`CronTimingMode`), pojedynczy punkt wejścia `cron.php` / `cron:run`.

---

## 4. API, SSE i Strażnik Formatu (`HttpFoundation`, `Atpi`, `LiveData`)

- **Strict Format Guard (`Response::lockFormat()` + `ResponseFormat` + `HttpStatus`):**
  Enum kodów HTTP RFC 9110 i twarda blokada formatu (`json`, `sse`) — próba wyrenderowania widoku HTML lub przekierowania w trybie API/SSE rzuca `ResponseFormatViolationException`.
- **Immutable API Envelope (`Atom\Atpi\AtpiEnvelope`):**
  Standaryzowana koperta JSON (`final readonly class` + `JsonSerializable`) z fabrykami `success()`, `paginated()` i obsługą błędów `422` (`AtpiValidationException`, `AtpiErrorCode`) oraz podpisów HMAC-SHA256.
- **O(1) SSE Streaming (`Atom\LiveData\LiveData` + `LiveDataBrokerInterface`):**
  Strumieniowanie `text/event-stream` za pomocą generatorów `O(1)` RAM, automatyczne dogrywanie zdarzeń po `Last-Event-ID` przez ograniczony bufor pierścieniowy (`MemoryLiveDataBroker`, `RedisLiveDataBroker`) oraz ramki `: heartbeat`.

---

## 5. Bezpieczeństwo, Bazy Danych i Logowanie (`Security`, `DataBase`, `Log`, `LogStream`)

- **Early Security Gate w `Atom::handle()`:**
  `AccessGuard` (IPv4/IPv6 CIDR, fingerprinty, kraje/ASN, blokady DB) oraz bezstanowy `RateLimiter` (`RateLimitDecision`, `429`) + strażnik rozmiaru ładunku (`413`) wykonywane przed inicjalizacją DB, sesji, middleware'ów i kontrolerów.
- **O(1) Database Streaming & Safe Writes (`Database`, `DbModel`):**
  Strumieniowanie wyników `stream()`, `streamTable()`, `DbModel::streamAll()` przez `Generator` ze zwalnianiem kursora w `finally`; atomowe `upsertRow()`, `insertBatch()`, `incrementColumn()`, `decrementColumn()` oraz interpolacja prefiksu tabel.
- **Agent-Safe Logging & Read-Only Stream (`LogAnonymizer`, `T4LOG`, `LogStream`):**
  - `T4LOG` przechwytuje błędy globalne/shutdown z deduplikacją, ochroną przed rekurencją i obserwatorem `\WeakMap`.
  - `LogAnonymizer` zapisuje logi JSONL dla agentów AI (`runtime/log/agent/*_agent.jsonl`) ze ścieżkami względnymi i deterministyczną anonimizacją IP/e-maili/sekretów.
  - `LogStream` udostępnia logi wyłącznie w trybie **read-only** (`GET`/`HEAD`) z podpisem `Ed25519` / `HMAC-SHA256`, oknem anti-replay, kompresją i opcjonalnym szyfrowaniem AEAD.

---

## 6. Moduły, Konfiguracja, Cache RAM i Klaster (`Modules`, `Config`, `Cache`, `AtomExchange`, `AtomCluster`, `McpServer`)

- **First-Class Modules (`AtomModuleInterface` + `ModuleMigrationRunner`):**
  Moduły w `Atom/Modules/<Nazwa>/` definiują `dependencies()`, `boot(Atom $app)` oraz `registerCommands(Terminal $terminal)`. Migracje w `migration/` używają prefiksu z inicjałów modułu (np. `ae0001_`, `ac0001_`, `ag0001_`, `ed0001_`, `oa0001_`, `pp0001_`, `ti0001_`).
- **Adaptive RAM Cache (`MemoryCacheManager`):**
  Automatyczny dobór backendu `apcu` -> `sysv` -> `memory` z TTL (`\Time\Duration`), LRU, tagami, blokadami (`withLock`) i kolejką IPC.
- **DotConfig & XSS-Safe Template Registry (`DotConfig`, `DataRegistry`, `TemplateInterpolator`):**
  Odczyt konfiguracji kropkowo (`config('database.choices.mysql.host')`) oraz rejestracja i interpolacja zmiennych `{{klucz.podklucz}}` w HTML z automatyczną ochroną XSS.
- **Encrypted Inter-Node Exchange & Cluster (`AtomExchange`, `AtomCluster`, `OAuth`, `McpServer`):**
  - Wymiana pakietów szyfrowanych (`XChaCha20-Poly1305` + `X25519` ECDH + `Ed25519` ACL + anti-replay + sumy kontrolne + ochrona zip-bomb) przez Redis / `\Io\Poll\Context` / HTTP.
  - `ClusterSupervisor` z automatycznym failoverem (`backup_supervisor`), `OAuth` 2.0 + PKCE (`S256`) oraz `McpServer` (JSON-RPC 2.0 HTTP/STDIO z maskowaniem sekretów).
