# Zakaz ręcznej edycji plików `.min.*` — używaj buildera `minify`

1. **Nigdy nie edytuj bezpośrednio plików `*.min.js`, `*.min.css` ani innych wygenerowanych plików `*.min.*`** (np. w `storage/assets/`).
2. Wszelkie zmiany w stylach i skryptach wprowadzaj **wyłącznie w plikach źródłowych** (np. `resources/css/...` oraz `resources/js/...`).
3. Po zakończeniu zmian w plikach źródłowych **zawsze uruchom builder projektu**, aby wygenerować/zaktualizować pliki zminifikowane:
   ```bash
   php atom.php minify
   ```
   (lub alias `php atom.php shrink`).
4. Po uruchomieniu buildera zweryfikuj wynik (np. brak błędów wykonania oraz poprawność składni wygenerowanych plików JS).
