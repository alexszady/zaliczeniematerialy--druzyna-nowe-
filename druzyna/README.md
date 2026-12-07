# ⚽ System zarządzania drużyną piłkarską (PHP + MySQL)

## Uruchomienie (XAMPP)
1. Skopiuj folder do `C:\xampp\htdocs\druzyna`.
2. W XAMPP włącz **Apache** i **MySQL**.
3. Wejdź na `http://localhost/druzyna/` – baza `druzyna`, tabele i dane przykładowe tworzą się **automatycznie**
   (ręczny import `baza.sql` nie jest już potrzebny, ale nadal działa).
4. Wejdź na `http://localhost/druzyna/login.php` i załóż konto administratora (tylko z localhost, hasło min. 8 znaków).

Bez MySQL: `DRUZYNA_DB=sqlite php -S localhost:8000` – baza w pliku `data/druzyna.sqlite`.
Ustawienia (nazwa drużyny, dane MySQL) są w `config.php`.

## Funkcje
- **Start**: odliczanie do następnego meczu, forma (Z/R/P), bilans, najbliższe mecze, ostatnie wyniki, top strzelcy
- **Zawodnicy**: lista, dodawanie/edycja/usuwanie, unikalne numery koszulek, filtr pozycji, wyszukiwarka, sortowanie
- **Terminarz**: CRUD meczów, wynik jako dwa pola, status (zaplanowany / rozegrany / brak wyniku), filtry
- **Statystyki**: punkty, średnie goli, różnica bramek, wykresy słupkowe, podział na pozycje, G+A
- **Tabela strzelców**: podium + ranking z remisami
- **Eksport**: CSV (zawodnicy, terminarz) i kalendarz `.ics` (do Google/Outlook)
- Tryb jasny/ciemny, pełna responsywność, dostępność (skip-link, focus, aria-sort), druk

## Bezpieczeństwo
Zapytania przygotowane (PDO), escapowanie HTML, tokeny CSRF, hasła `password_hash`, regeneracja sesji,
blokada logowania po 5 błędnych próbach (60 s), nagłówki CSP/X-Frame-Options, ochrona eksportu CSV przed formułami.

## Pliki
`config.php` ustawienia · `lib.php` baza, narzędzia, układ · `index/zawodnicy/statystyki/strzelcy/terminarz.php` strony ·
`login/logout/konto.php` administrator · `export.php` CSV/ICS · `assets/style.css`, `assets/app.js` · `baza.sql` schemat
