# Ochrona Rdzenia `Atom/` i Raportowanie Braków / Błędów (`atomBrakuje.tt`, `atomBlad.tt`)

Reguła zawsze aktywna. Bezwzględnie chroń kod rdzenia frameworka `Atom/`.

1. **Zakaz modyfikacji rdzenia `Atom/`:**
   - **Nigdy nie edytuj, nie usuwaj ani nie zmieniaj żadnych plików wewnątrz katalogu `Atom/`** (rdzeń frameworka Atom jest traktowany jako nienaruszalny).
2. **Najpierw sprawdzaj rdzeń, potem pisz własne funkcje poza `Atom/`:**
   - Zanim napiszesz nową funkcję, helper lub mechanizm, najpierw sprawdź, czy odpowiednia funkcjonalność istnieje już w `Atom/`.
   - Dopiero gdy upewnisz się, że danej funkcjonalności nie ma w `Atom/`, napisz własną implementację w warstwie aplikacyjnej (np. w `app/`), nie naruszając `Atom/`.
3. **Dokumentuj braki w `atomBrakuje.tt`:**
   - Za każdym razem, gdy podczas pracy okaże się, że w rdzeniu `Atom/` brakuje potrzebnej funkcji, klasy, metody lub opcji, **zapisz informację o tym braku w pliku `atomBrakuje.tt` w katalogu głównym projektu** (`./atomBrakuje.tt`), dopisując krótki, konkretny opis czego brakuje i do czego było potrzebne (oraz gdzie zastosowano obejście w `app/`).
4. **Dokumentuj błędy rdzenia w `atomBlad.tt` (bez zmieniania `Atom/`):**
   - Gdy wykryjesz lub weryfikujesz błąd w rdzeniu `Atom/`, **nie modyfikuj plików w `Atom/`** — zamiast tego wykonaj zrzut raportu do pliku **`atomBlad.tt`** w katalogu głównym danego projektu (`./atomBlad.tt`).
   - Raport w `atomBlad.tt` powinien zawierać:
     1. **Log błędu** (treść wyjątku, stack trace, kontekst).
     2. **Przyczynę** (co dokładnie w kodzie `Atom/` powoduje problem).
     3. **Wszystkie wykryte i potencjalne miejsca** w `Atom/` z tym samym problemem (pliki i numery linii).
     4. **Sposób naprawy** (konkretne propozycje poprawki w kodzie oraz ewentualne obejście/konfigurację, bez samodzielnego edytowania `Atom/`).
