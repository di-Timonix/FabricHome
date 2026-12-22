---
name: newatom-design-patterns
description: >-
  Comprehensive catalog and usage guide for modern PHP 8.6.0+ design patterns extracted from the newatom framework.
  Use when designing new modules, services, DTOs, async workflows, API/SSE endpoints, security gates, or refactoring existing Atom/app components.
---

# Nowoczesne Wzorce Projektowe `newatom`

Ten skill zawiera skondensowaną wiedzę o nowoczesnych wzorcach architektonicznych i projektowych zaimplementowanych w repozytorium `newatom` (etapy 1–15).

## Kiedy używać

- Projektowanie nowych modułów w `Atom/Modules/<Nazwa>` (`AtomModuleInterface`, migracje, komendy CLI).
- Tworzenie bezstanowych serwisów, `final readonly` DTO, kopert API (`AtpiEnvelope`) i obiektów wartości (`TypeConvertibleInterface`).
- Implementacja równoległych zadań I/O (`Atom\Async\Async`, `FiberScheduler`, `Swoole`/`OpenSwoole`) oraz zadań po wysłaniu odpowiedzi (`AsyncEventQueue`).
- Dodawanie bezstratnej telemetrii (`RuntimeProbeInterface`, `CompositeRuntimeProbe`), wczesnych bramek bezpieczeństwa (`RateLimiter`, `AccessGuard`) lub strumieniowania `O(1)` (`Generator`).

## Katalog wzorców

Pełny katalog wzorców, interfejsów, klas referencyjnych i konwencji z `newatom` znajduje się w:
- [references/patterns-catalog.md](./references/patterns-catalog.md)

## Zasady stosowania

1. W projekcie **Tindex** rdzeń `Atom/` jest chroniony (nie modyfikuj plików w `Atom/`). Wzorce z katalogu stosuj przy budowie modułów, serwisów, DTO i endpointów w `app/` oraz konfiguracji w `config/`.
2. Zawsze łącz te wzorce z regułami z `.agents/rules/php-86-performance.md` (`declare(strict_types=1);`, prefiks `\`, PFA, pipe operator `|>`, `\Time\Duration`, `\SortDirection`, `\Io\Poll`).
3. Nie duplikuj istniejących mechanizmów — sprawdzaj najpierw, czy odpowiedni kontrakt lub helper już istnieje w `Atom/` lub `Atom/Config/EnvFunction.php`.
4. Wszystkie nowe konfiguracje umieszczaj wyłącznie w `config/*.php` w formacie `'default'` + `'choices'` lub `'on' => (bool) env(...)`.
