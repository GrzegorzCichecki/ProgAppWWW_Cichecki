wersja v1.6   

## Dostęp do panelu
oczekiwane:   Bez logowania widać formularz, a nie listę ani edytor. Bezpośredni POST dodania, edycji i usunięcia daje 403; baza pozostaje bez zmian.  
rezultat:    bez logowania widać tylko formularz

## Logowanie i sesja
oczekiwane: błędne hasło ponownie pokazuje formularz i nie ustawia flagi. Poprawne
logowanie zmienia id sesji i otwiera panel. Po wylogowaniu zapis jest
zablokowany, a wcześniejszy wybór w katalogu pozostaje
rezultat: zgodny z oczekiwaniami


## Dodanie i publikacja
oczekiwane: Dodaj szkic, potem go opublikuj. Zmieniają się menu i dostępność adresu
publicznego. Powtórzony alias daje 409 bez utworzenia rekordu    
rezultat: zgodne z oczekiwaniami, oprócz kodu 409


## Edycja i odświeżenie
oczekiwane:Zmień tytuł i treść. Id i alias pozostają te same. Widać POST 303, potem
GET 200; odświeżenie nie ponawia operacji. Zapis niezmienionych pól też
kończy się sukcesem.     
rezultat: zgodne z oczekiwaniami, oprócz post 303


## Usuwanie i strona główna
oczekiwane: GET i anulowanie nie usuwają. Potwierdzony POST usuwa tylko wskazany
rekord. Usunięcie lub wyłączenie glowna daje 409. Inne strony działają     
rezultat: zgodnie z oczekiwaniami, próba wyłączenia głównej nie daje 409 ale też nie wyłącza strony


## Walidacja i token CSRF
oczekiwane: Sprawdź pusty tytuł, id równe 0, tablicę zamiast id i niepoprawny alias: 400.
Nieistniejące dodatnie id: 404. Brak lub zmiana tokenu: 403. Dane nie
zmieniają się    
rezultat:częściowo poprawne



## Treść HTML i stare funkcje
oczekiwane: Próba wstawienia skryptu, zdarzenia onclick i zamknięcia textarea nie
uruchamia kodu w panelu ani sklepie. Zachowane są polskie znaki, trzy filmy,
AJAX i katalog z sesją.    
rezultat: Zachowane są polskie znaki, trzy filmy, AJAX i katalog z sesją.



## Awaria połączenia panelu
oczekiwane:Błędny port w cfg_admin.php daje 500 bez szczegółów technicznych.
Publiczny odczyt przez cfg.php nadal działa. Przywróć port po próbie.     
rezultat: zgodnie z oczekiwaniami



## 
oczekiwane:     
rezultat: