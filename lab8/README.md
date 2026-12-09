wersja v1.7
wysyłanie wiadomości z formularza: uzytkownik wypełnia formularz, jeżeli dane sa poprawne informacje przesyłane są do funkcji która wysyła wiadomość   
zmiana hasła: uzytkownik wypelnia formularz, strona sprawdza czy wpisany adres jest poprawnym adresem email, nastepnie sprawdza czy w bazie danych jest podany adres email, jesli jest wysyla wiadomosc link z tokenem, ten token zapisywany jest w bazie. Gdy uruchomimy link strona sprawdza czy token jest zapisany w bazie jesli jest to pojawia sie formularz wpisania nowego hasła, jezeli haslo spelnia wymagania to zapisywane jest w bazie, a pola w bazie zawierajace token do zmiany oraz czas wygasniecia sa ustawiane na NULL    
błędy: gdy wystepuje błąd serwer to wyłapuje i wyrzuca odpowiedni kod http, błąd nie pokazuje komunikatów php na stronie ani nie przerywa pracy strony.


##  Kontakt i odświeżenie
oczekiwany wynik: Wyślij wiadomość z polskimi znakami. Jest jeden e-mail z poprawnymi
From, To i Reply-To. Po POST 303 następuje GET; odświeżenie nie wysyła
drugi raz.     
zaobserwowany wynik: zgodny z oczekiwaniami    

## Błędy i awaria poczty
oczekiwany wynik: Błędny e-mail lub puste pole: 400. Brak CSRF: 403. Zbyt szybka ponowna
wysyłka: 429. Przy wyłączonym Mailpit, po upływie limitu, kontakt daje 503.     
zaobserwowany wynik: zgodny z oczekiwaniami

## Prośba o link
oczekiwany wynik: Znany i nieznany adres dają ten sam komunikat i kod odpowiedzi. Mailpit
odbiera link tylko dla istniejącego konta. W bazie jest skrót kodu; w
wiadomości nie ma hasła.    
zaobserwowany wynik: zgodny z oczekiwaniami

## Zmiana hasła i sesja
oczekiwany wynik: Dwa wejścia przez GET nie zużywają linku. Po zmianie stare hasło jest
odrzucane, a nowe pozwala się zalogować. Sesja sprzed resetu traci dostęp
do CMS, ale zachowuje wybór produktu.
zaobserwowany wynik: zgodny z oczekiwaniami

## Ważność linku
oczekiwany wynik: Użyty i zastąpiony link dają 400. Ustaw lokalnie termin ważności na czas
przeszły. Próba z wygasłym linkiem też daje 400 i nie zmienia hasła.    
zaobserwowany wynik: zgodny z oczekiwaniami  

## Funkcje z poprzednich zajęć
oczekiwany wynik: Panel nadal zapisuje podstrony, szkic jest ukryty, a katalog, filmy i AJAX
działają. Przywróć ustawienia i dane testowe po próbach.     
zaobserwowany wynik: zgodny z oczekiwaniami


uruchomienie Mailpit: w cmd wpisz mailpit --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025 aby wejsc na skrzynke w przegladarce wpisz  http://127.0.0.1:8025/   
aby odtworzyc baze uzyj kwerend z plików z folderu sql    
aby zalozyc konto dodaj rekord do bazy danych    
