# System zarządzania drużyną piłkarską (PHP + MySQL, XAMPP)

## Instalacja
1. Skopiuj folder `druzyna-php` do `C:\xampp\htdocs\` (np. `C:\xampp\htdocs\druzyna-php`).
2. W XAMPP uruchom **Apache** i **MySQL**.
3. W phpMyAdmin (`http://localhost/phpmyadmin`) wybierz **Import** i wczytaj `baza.sql`
   (tworzy bazę `druzyna` z tabelami `players` i `matches` oraz danymi startowymi).
4. Otwórz `http://localhost/druzyna-php/`.

Dane połączenia (domyślnie `root`, bez hasła) są w `config.php`.

## Administrator
Po instalacji wejdź na `http://localhost/druzyna-php/login.php` na komputerze z XAMPP.
Przy pierwszym wejściu ustawiasz login i hasło. Goście mogą tylko przeglądać;
dodawanie, edycja i usuwanie wymagają zalogowania. Hasło zmienisz w zakładce **Konto**.
Zapomniane hasło: w phpMyAdmin usuń wiersz z tabeli `admins` i ustaw konto od nowa.

## Funkcje
- Zawodnicy: lista, dodawanie, edycja, usuwanie
- Statystyki: sumy, najlepsi zawodnicy, podsumowanie wg pozycji, gole na mecz
- Tabela strzelców
- Terminarz: lista, dodawanie, edycja, usuwanie meczów (wynik `-` = mecz zaplanowany)
- Start: bilans meczów (wynik zapisuj jako nasze:przeciwnika), najbliższe mecze, ostatnie wyniki, strzelcy
- Wyszukiwanie i sortowanie w tabelach

## Pliki
`config.php` połączenie · `lib.php` wspólne funkcje i układ strony · `index.php`, `zawodnicy.php`,
`statystyki.php`, `strzelcy.php`, `terminarz.php` strony · `assets/style.css` styl · `baza.sql` baza

## Ograniczenia
Tabele `players` i `matches` są niezależne (bez kluczy obcych).
