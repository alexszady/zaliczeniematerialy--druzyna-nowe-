# Co zostało ulepszone (do oceny za aktywność)

## Naprawione błędy w oryginale
- Brakowało `assets/style.css` i `assets/app.js` w głównym folderze – strona wyświetlała się bez stylów.
- README obiecywał wyszukiwanie i sortowanie, których nie było – dodane.
- Tabela strzelców porównywała gole bez rzutowania typów; nowy kod rzutuje na `int`.
- Mecze z minioną datą i bez wyniku były niewidoczne w statystykach – dodany status „brak wyniku” i ostrzeżenie.
- Wynik wpisywany ręcznie jako tekst (np. „3-1”) – teraz dwa pola liczbowe z walidacją.
- Brak kontroli duplikatów numerów koszulek – dodana.
- `sleep(1)` blokował serwer przy złym haśle – zastąpiony licznikiem prób i blokadą 60 s.

## Nowe funkcje
Odliczanie do meczu, forma Z/R/P, punkty i średnie, wykresy słupkowe, podium strzelców, filtry i sortowanie
(bez odświeżania strony), eksport CSV i .ics, tryb ciemny, menu mobilne, auto-instalacja bazy,
tryb SQLite bez konfiguracji, nagłówki bezpieczeństwa, `.htaccess`.

## Testy wykonane
Wszystkie strony zwracają 200 · gość nie może modyfikować danych (przekierowanie) · zły token CSRF → 400 ·
duplikat numeru i niepełny wynik odrzucone · HTML w nazwie zawodnika jest escapowany · brak błędów w konsoli JS ·
wygląd sprawdzony w trybie jasnym, ciemnym i na telefonie.
