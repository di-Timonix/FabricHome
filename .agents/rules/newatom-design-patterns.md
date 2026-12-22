# Nowoczesne Wzorce Projektowe z `newatom`

Reguła zawsze aktywna — opisuje nowoczesne wzorce architektoniczne i projektowe wypracowane w `newatom` (PHP 8.6.0+, Stateless, Swoole/Fiber, Zero-Overhead). Stosuj je przy projektowaniu i refaktoryzacji kodu w tym projekcie.

1. **Kontrakty i Adaptery (`Contract/` + `Driver/` + `Enum`):**
   - Rozdzielaj abstrakcję od implementacji poprzez dedykowane interfejsy w `Contract/` (np. `AtomModuleInterface`, `LiveDataBrokerInterface`, `RedisAdapterInterface`, `CronStoreInterface`, `MailerDriverInterface`, `TypeConvertibleInterface`).
   - Sterowniki wybieraj przez typowany `enum` (np. `AsyncDriver`, `CronTimingMode`, `AsyncQueueStage`, `ResponseFormat`) oraz wzorzec konfiguracji `'default' => env(...)` + `'choices' => [...]` w `config/*.php`.

2. **Niemutowalne DTO i Koperty (`final readonly`):**
   - Dane domenowe, werdykty, zdarzenia, metryki i odpowiedzi API modeluj jako `final readonly class` z promowanymi właściwościami i nazwanymi konstruktorami statycznymi (np. `AtpiEnvelope::success()`, `AtpiEnvelope::paginated()`, `SseEvent`, `BlockVerdict`, `RateLimitDecision`, `NodeTelemetry`, `ResourceSnapshot`, `ExchangePacket`, `OAuthTokenPair`).
   - Dla obiektów domenowych wymagających konwersji DB <-> PHP <-> Form implementuj `Atom\Filter\TypeConvertibleInterface` (`fromDatabase`, `fromForm`, `toDatabase`) oraz atrybut `#[Cast]` z `Atom\Filter\TypeCaster`.

3. **Bezstratna Obserwowalność (`Null` Fast-Path + `CompositeRuntimeProbe`):**
   - Punkty pomiarowe w rdzeniu (`$app->probe === null`) wykonują wyłącznie pojedyncze sprawdzenie `!== null` (zero alokacji, zero domknięć w produkcji).
   - Wiele sond diagnostycznych (`PerformanceProfiler`, `TrafficInspector`) łącz przez `CompositeRuntimeProbe::attach()`, bez sprzęgania modułów między sobą.

4. **Bezstanowość, Pamięć `O(1)` i Zasoby (`Generator` + `WeakMap` + `try/finally`):**
   - Serwisy trzymaj jako `final readonly` bez mutowalnego stanu żądania. Powiązania obiektów/obserwatorów/włókien przechowuj wyłącznie w `\WeakMap` lub `\WeakReference`.
   - Duże zbiory danych (SQL `Database::stream()`, `DbModel::streamAll()`, strumienie logów `LogStream`, SSE `LiveData`) przetwarzaj przez `Generator` (`yield`) ze stałym narzutem `O(1)` RAM i zwalnianiem kursora/uchwytu w `finally`.

5. **Wczesne Bramki Bezpieczeństwa i Strażnik Formatu (`Early Gate` + `Format Lock`):**
   - Walidację ruchu i ochronę zasobów (`AccessGuard`, `RateLimiter`, limit rozmiaru ładunku) uruchamiaj na najwcześniejszym etapie `Atom::handle()` — przed bazą danych, sesją, middleware'ami i kontrolerami.
   - W trybach API (`atpi`) i strumieniowych (`sse`) blokuj format odpowiedzi (`Response::lockFormat()`), rzucając wyjątek przy próbie renderowania HTML lub przekierowania.
   - Logi dla agentów AI (`LogAnonymizer`, `T4LOG`) oraz zdalny odczyt (`LogStream`) muszą automatycznie maskować sekrety, anonimizować IP/e-maile i używać ścieżek względnych.

6. **Współbieżność Hybrydowa (`\Fiber` + `\Io\Poll` / `Swoole` + `AsyncEventQueue`):**
   - Kod asynchroniczny pisz pod zunifikowane API `Atom\Async\Async` (`Future`, `Channel`, `Semaphore`), które automatycznie deleguje do korutyn `Swoole`/`OpenSwoole` lub natywnego `FiberScheduler` (`\SplQueue` + `\SplPriorityQueue` + `\Io\Poll\Context`).
   - Zadania odroczone dziel na etapy cyklu życia: `Timed` (`atTime` z `\Time\Duration`), `BeforeResponse` oraz `AfterResponse` (po wysłaniu odpowiedzi przez FPM/FastCGI/OpenSwoole).

7. **Modułowość i Konfiguracja Kropkowa (`AtomModuleInterface` + `DotConfig` + `DataRegistry`):**
   - W projekcie **Tindex** katalog `Atom/` jest chroniony (read-only), dlatego nowe moduły domenowe aplikacji (np. crawler, indekser) tworzymy w `app/` z użyciem wzorców z `newatom`, a migracje aplikacyjne w `migrations/` (z zachowaniem prefiksów z inicjałów modułu dla plików `.sql`).
   - Konfigurację odczytuj przez `DotConfig` (`config()` / `atom_config()`), a dane szablonowe z ochroną XSS przez `DataRegistry` (`atom_data()`) i interpolację `{{ścieżka}}`.

Szczegółowy katalog klas i wzorców znajduje się w skillu [newatom-design-patterns](.agents/skills/newatom-design-patterns/SKILL.md).
