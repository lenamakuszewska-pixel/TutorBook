# TutorBook — System rezerwacji korepetycji

## Uruchomienie aplikacji

Wymagania: PHP 8.4+ z włączonym rozszerzeniem `pdo_pgsql`, Composer oraz Docker
z Docker Compose (baza PostgreSQL 16). Rozszerzenie musi być aktywne w tym samym
PHP, którego używasz do uruchamiania aplikacji.

```bash
composer install
docker compose up -d database
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:catalog:seed
php -S 127.0.0.1:8000 -t public public/index.php
```

Do uruchomienia aplikacji z przykładowymi danymi użyj:

```bash
php bin/console app:demo:seed
```

Komenda jest idempotentna i tworzy 15 korepetytorów, 15 uczniów, po dwie
oferty dla każdego korepetytora oraz przykładowe rezerwacje. Dodaje też konto
administratora `admin@tutor.com`; nowe konta demo używają hasła `Demo1234!`.
Uruchamiaj ją wyłącznie w środowisku deweloperskim lub testowym.

Zarejestruj konto administratora i nadaj mu uprawnienia z konsoli:

```bash
php bin/console app:user:grant-admin admin@example.com
```

Nowe konta są aktywne od razu. Profile korepetytorów są zatwierdzane
automatycznie; profil staje się publiczny po uzupełnieniu danych, a oferta
pojawia się uczniom po jej aktywowaniu. Administrator może nadal zarządzać
kontami i katalogiem.
Powiadomienia e-mail wymagają skonfigurowania `MAILER_DSN`. Przypomnienia o
lekcjach w ciągu 24 godzin uruchamia polecenie
`php bin/console app:reservations:send-reminders` (można dodać je do crona).

Testy uruchomisz poleceniem `php bin/phpunit`.

Płatności są obecnie ewidencjonowane jako należności i mogą być ręcznie
rozliczane przez administratora. Uruchomienie prawdziwych płatności online
wymaga wybrania operatora i skonfigurowania jego danych dostępowych.

## Opis projektu

Celem projektu jest stworzenie aplikacji internetowej umożliwiającej wyszukiwanie korepetytorów, przeglądanie dostępnych terminów oraz rezerwowanie lekcji indywidualnych.

System przeznaczony jest dla uczniów, rodziców oraz niezależnych korepetytorów. Aplikacja ma ułatwiać organizację zajęć, zarządzanie harmonogramem spotkań oraz monitorowanie historii i kosztów korepetycji.

System powinien obsługiwać trzy podstawowe role użytkowników: **uczeń/rodzic**, **korepetytor** oraz **administrator**.

## 1. Wymagania funkcjonalne

### 1.1. Uczeń / rodzic

- Rejestracja, logowanie i zarządzanie profilem użytkownika.
- Wyszukiwanie korepetytorów według:
  - przedmiotu,
  - poziomu nauczania,
  - stawki godzinowej,
  - formy prowadzenia zajęć (stacjonarnie lub online).
- Przeglądanie profili korepetytorów zawierających opis, oferowane przedmioty, ceny i dostępne terminy.
- Przeglądanie wolnych terminów w kalendarzu korepetytora.
- Rezerwowanie lekcji w wybranym terminie.
- Przeglądanie historii oraz nadchodzących rezerwacji.
- Możliwość anulowania rezerwacji zgodnie z ustalonymi zasadami.
- Otrzymywanie powiadomień o potwierdzeniu, zmianie lub odwołaniu lekcji.
- Podgląd kosztów zarezerwowanych i zrealizowanych zajęć.

### 1.2. Korepetytor

- Rejestracja i zarządzanie profilem korepetytora.
- Definiowanie oferowanych przedmiotów oraz poziomów nauczania.
- Ustalanie cen i czasu trwania lekcji.
- Określanie dostępności poprzez kalendarz:
  - definiowanie standardowych godzin pracy,
  - wskazywanie dni wolnych,
  - blokowanie wybranych terminów.
- Przeglądanie otrzymanych rezerwacji.
- Potwierdzanie lub odrzucanie zgłoszeń.
- Proponowanie zmiany terminu lekcji.
- Odwoływanie zaplanowanych spotkań.
- Oznaczanie lekcji jako zrealizowanych.
- Przeglądanie historii zajęć oraz zestawienia przychodów.

### 1.3. Administrator

- Zarządzanie kontami użytkowników.
- Weryfikacja i aktywacja kont korepetytorów.
- Przeglądanie i moderowanie profili korepetytorów.
- Zarządzanie listą przedmiotów i poziomów nauczania.
- Przeglądanie rezerwacji w systemie.
- Blokowanie kont naruszających regulamin.
- Podgląd podstawowych statystyk działania platformy.

## 2. Wymagania dotyczące rezerwacji

System powinien zapewniać prawidłową obsługę terminów zajęć.

- Nie można zarezerwować terminu, który jest już zajęty.
- Nie można dokonywać rezerwacji terminów z przeszłości.
- Rezerwacja powinna posiadać określony status, np.:
  - oczekująca,
  - potwierdzona,
  - odrzucona,
  - anulowana,
  - zrealizowana.
- Zmiana terminu wymaga sprawdzenia dostępności korepetytora.
- System powinien uwzględniać czas trwania lekcji podczas sprawdzania konfliktów terminów.
- Po anulowaniu rezerwacji termin powinien ponownie stać się dostępny, o ile nie został zablokowany z innego powodu.
- System powinien zapobiegać jednoczesnemu zatwierdzeniu dwóch rezerwacji na ten sam termin.

## 3. Proponowany model danych

Przykładowe encje:

| Encja | Opis |
|---|---|
| `User` | Dane użytkowników oraz ich role |
| `TutorProfile` | Profil korepetytora, opis i dane kontaktowe |
| `Subject` | Przedmioty oferowane w systemie |
| `TutorOffer` | Przedmiot, poziom nauczania, cena i czas trwania lekcji |
| `Availability` | Dostępność korepetytora |
| `Reservation` | Rezerwacje lekcji i ich statusy |
| `Notification` | Powiadomienia dla użytkowników |

Model danych może zostać rozszerzony w zależności od przyjętej architektury aplikacji.

## 4. Funkcjonalności dodatkowe

Funkcjonalności przeznaczone do realizacji po ukończeniu podstawowej wersji aplikacji:

- **Oceny i opinie** – możliwość wystawiania ocen korepetytorom po zrealizowanych zajęciach.
- **Powiadomienia e-mail** – automatyczne przypomnienia o nadchodzących lekcjach.
- **Lekcje cykliczne** – rezerwowanie zajęć powtarzających się co tydzień.
- **Kalendarz interaktywny** – prezentacja dostępności i rezerwacji w widoku tygodniowym lub miesięcznym.
- **Eksport do kalendarza** – generowanie wydarzeń w formacie iCalendar (`.ics`).
- **Raporty finansowe** – miesięczne zestawienia przychodów korepetytorów i wydatków uczniów.
- **Wiadomości** – wewnętrzny system komunikacji pomiędzy uczniem a korepetytorem.
- **Płatności online** – integracja z zewnętrznym operatorem płatności.

## 5. Wymagania techniczne

- Aplikacja internetowa z responsywnym interfejsem użytkownika.
- Relacyjna baza danych.
- Mechanizm uwierzytelniania i autoryzacji.
- Kontrola dostępu do funkcjonalności na podstawie ról użytkowników.
- Walidacja danych po stronie serwera.
- Obsługa błędów i odpowiednie komunikaty dla użytkownika.
- Bezpieczne przechowywanie haseł.
- Testy wybranych elementów logiki biznesowej, w szczególności mechanizmu rezerwacji.
- Dokumentacja instalacji i uruchomienia aplikacji.

## 6. Oczekiwany rezultat

Rezultatem projektu powinna być działająca aplikacja internetowa, w której:

1. Korepetytor może utworzyć profil, zdefiniować ofertę i udostępnić wolne terminy.
2. Uczeń może wyszukać korepetytora i zarezerwować wybraną lekcję.
3. Korepetytor może potwierdzić lub odrzucić rezerwację.
4. Obie strony mogą przeglądać harmonogram i historię zajęć.
5. Administrator może zarządzać użytkownikami oraz nadzorować działanie systemu.

**Najważniejszym elementem projektu jest poprawne zaimplementowanie mechanizmu rezerwacji, uwzględniającego dostępność korepetytorów, konflikty terminów oraz zmiany statusów rezerwacji.**


# TutorBook – struktura bazy danych

Proponowany model relacyjnej bazy danych dla aplikacji **System rezerwacji korepetycji**.

Przyjęto następujące założenia:

- Klucze główne `id` mają typ `BIGINT`.
- Klucze obce oznaczono jako `FK`.
- Pola opcjonalne mogą przyjmować wartość `NULL`.
- Daty i godziny spotkań przechowywane są jako `TIMESTAMP` (najlepiej `TIMESTAMPTZ` w PostgreSQL).
- Kwoty przechowywane są jako `DECIMAL(12,2)`.
- Nazwy tabel i kolumn zapisano w konwencji `snake_case`.
- Jeden użytkownik może być jednocześnie uczniem, rodzicem i korepetytorem.
- Dostępność korepetytora wynika z jego harmonogramu, wyjątków i istniejących rezerwacji.
- Rezerwacje zajmują przedział czasu, a nie tylko pojedynczą godzinę.

# 1. Tabele podstawowe

## 1.1. `user` – użytkownicy

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator użytkownika |
| `email` | VARCHAR(180), UNIQUE | Adres e-mail |
| `password_hash` | VARCHAR(255) | Hash hasła |
| `first_name` | VARCHAR(100) | Imię |
| `last_name` | VARCHAR(100) | Nazwisko |
| `phone` | VARCHAR(20), NULL | Numer telefonu |
| `roles` | JSON | Role użytkownika |
| `is_active` | BOOLEAN | Czy konto jest aktywne |
| `created_at` | TIMESTAMP | Data rejestracji |
| `updated_at` | TIMESTAMP | Data aktualizacji |

Przykładowe role: `ROLE_USER`, `ROLE_TUTOR`, `ROLE_ADMIN`.

## 1.2. `tutor_profile` – profile korepetytorów

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator profilu |
| `user_id` | BIGINT, FK, UNIQUE | Użytkownik będący korepetytorem |
| `display_name` | VARCHAR(150) | Nazwa wyświetlana |
| `description` | TEXT | Opis doświadczenia i sposobu prowadzenia zajęć |
| `education` | TEXT, NULL | Wykształcenie |
| `city` | VARCHAR(100), NULL | Miasto |
| `online_available` | BOOLEAN | Czy prowadzi lekcje online |
| `onsite_available` | BOOLEAN | Czy prowadzi lekcje stacjonarne |
| `verification_status` | VARCHAR(20) | Status weryfikacji |
| `is_public` | BOOLEAN | Czy profil jest widoczny |
| `created_at` | TIMESTAMP | Data utworzenia |
| `updated_at` | TIMESTAMP | Data aktualizacji |

## 1.3. `subject` – przedmioty

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator przedmiotu |
| `name` | VARCHAR(150) | Nazwa przedmiotu |
| `slug` | VARCHAR(160), UNIQUE | Identyfikator tekstowy |
| `description` | TEXT, NULL | Opis |
| `is_active` | BOOLEAN | Czy przedmiot jest dostępny |

Przykładowe przedmioty: Matematyka, Fizyka, Chemia, Informatyka, Język angielski.

## 1.4. `education_level` – poziomy nauczania

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator poziomu |
| `name` | VARCHAR(100) | Nazwa poziomu |
| `description` | TEXT, NULL | Opis |
| `sort_order` | INTEGER | Kolejność wyświetlania |
| `is_active` | BOOLEAN | Czy poziom jest aktywny |

Przykładowe poziomy: Szkoła podstawowa, Szkoła średnia – podstawowy, Szkoła średnia – rozszerzony, Studia.

## 1.5. `tutor_offer` – oferty korepetycji

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator oferty |
| `tutor_id` | BIGINT, FK | Profil korepetytora |
| `subject_id` | BIGINT, FK | Przedmiot |
| `education_level_id` | BIGINT, FK | Poziom nauczania |
| `title` | VARCHAR(200) | Nazwa oferty |
| `description` | TEXT, NULL | Opis zajęć |
| `price` | DECIMAL(12,2) | Cena lekcji |
| `duration_minutes` | INTEGER | Czas trwania w minutach |
| `lesson_mode` | VARCHAR(20) | Online / stacjonarnie |
| `is_active` | BOOLEAN | Czy oferta jest aktywna |
| `created_at` | TIMESTAMP | Data utworzenia |
| `updated_at` | TIMESTAMP | Data aktualizacji |

Korepetytor może posiadać wiele ofert, np. matematyka podstawowa – 60 minut, matematyka rozszerzona – 90 minut.

## 1.6. `availability` – standardowy harmonogram dostępności

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator wpisu |
| `tutor_id` | BIGINT, FK | Profil korepetytora |
| `day_of_week` | SMALLINT | Dzień tygodnia (1–7) |
| `start_time` | TIME | Godzina rozpoczęcia |
| `end_time` | TIME | Godzina zakończenia |
| `valid_from` | DATE, NULL | Początek obowiązywania |
| `valid_to` | DATE, NULL | Koniec obowiązywania |
| `is_active` | BOOLEAN | Czy wpis jest aktywny |

Przykład:

| Dzień | Od | Do |
|---|---|---|
| Poniedziałek | 15:00 | 20:00 |
| Wtorek | 16:00 | 19:00 |
| Czwartek | 14:00 | 20:00 |
| Sobota | 09:00 | 14:00 |

Jeden korepetytor może posiadać kilka przedziałów dostępności w ciągu dnia.

## 1.7. `availability_exception` – wyjątki w harmonogramie

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator wyjątku |
| `tutor_id` | BIGINT, FK | Profil korepetytora |
| `start_at` | TIMESTAMP | Początek wyjątku |
| `end_at` | TIMESTAMP | Koniec wyjątku |
| `exception_type` | VARCHAR(20) | Blokada / dodatkowa dostępność |
| `reason` | VARCHAR(255), NULL | Powód |
| `created_at` | TIMESTAMP | Data utworzenia |

Przykłady:

- Urlop od 10 do 17 lipca.
- Niedostępność w poniedziałek od 16:00 do 18:00.
- Dodatkowe godziny pracy w niedzielę.

## 1.8. `reservation` – rezerwacje lekcji

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator rezerwacji |
| `tutor_offer_id` | BIGINT, FK | Wybrana oferta |
| `student_id` | BIGINT, FK | Użytkownik dokonujący rezerwacji |
| `start_at` | TIMESTAMP | Początek lekcji |
| `end_at` | TIMESTAMP | Koniec lekcji |
| `lesson_mode` | VARCHAR(20) | Online / stacjonarnie |
| `price` | DECIMAL(12,2) | Cena uzgodniona przy rezerwacji |
| `status` | VARCHAR(20) | Status rezerwacji |
| `student_note` | TEXT, NULL | Uwagi ucznia |
| `tutor_note` | TEXT, NULL | Uwagi korepetytora |
| `created_at` | TIMESTAMP | Data utworzenia |
| `updated_at` | TIMESTAMP | Data aktualizacji |

Przykładowe statusy:

- `pending` – oczekująca,
- `confirmed` – potwierdzona,
- `rejected` – odrzucona,
- `cancelled` – anulowana,
- `completed` – zrealizowana.

Cena i czas trwania rezerwacji powinny być utrwalane w momencie jej utworzenia. Późniejsza zmiana oferty nie może automatycznie zmieniać warunków już umówionej lekcji.

# 2. Tabele dodatkowe

## 2.1. `notification` – powiadomienia

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator powiadomienia |
| `user_id` | BIGINT, FK | Odbiorca |
| `reservation_id` | BIGINT, FK, NULL | Powiązana rezerwacja |
| `type` | VARCHAR(50) | Typ powiadomienia |
| `title` | VARCHAR(200) | Tytuł |
| `content` | TEXT | Treść |
| `is_read` | BOOLEAN | Czy przeczytane |
| `created_at` | TIMESTAMP | Data utworzenia |
| `read_at` | TIMESTAMP, NULL | Data odczytania |

## 2.2. `reservation_status_history` – historia zmian statusów

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator wpisu |
| `reservation_id` | BIGINT, FK | Rezerwacja |
| `old_status` | VARCHAR(20), NULL | Poprzedni status |
| `new_status` | VARCHAR(20) | Nowy status |
| `changed_by_id` | BIGINT, FK | Użytkownik dokonujący zmiany |
| `changed_at` | TIMESTAMP | Data zmiany |
| `comment` | TEXT, NULL | Uzasadnienie |

## 2.3. `reschedule_request` – propozycje zmiany terminu

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator propozycji |
| `reservation_id` | BIGINT, FK | Rezerwacja |
| `requested_by_id` | BIGINT, FK | Osoba proponująca zmianę |
| `proposed_start_at` | TIMESTAMP | Proponowany początek |
| `proposed_end_at` | TIMESTAMP | Proponowany koniec |
| `status` | VARCHAR(20) | Oczekująca / zaakceptowana / odrzucona |
| `message` | TEXT, NULL | Uzasadnienie |
| `created_at` | TIMESTAMP | Data zgłoszenia |
| `resolved_at` | TIMESTAMP, NULL | Data rozpatrzenia |

## 2.4. `review` – oceny korepetytorów

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator opinii |
| `reservation_id` | BIGINT, FK, UNIQUE | Zrealizowana lekcja |
| `author_id` | BIGINT, FK | Autor opinii |
| `rating` | SMALLINT | Ocena od 1 do 5 |
| `comment` | TEXT, NULL | Treść opinii |
| `created_at` | TIMESTAMP | Data wystawienia |

## 2.5. `recurring_booking` – rezerwacje cykliczne

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator cyklu |
| `tutor_offer_id` | BIGINT, FK | Oferta |
| `student_id` | BIGINT, FK | Uczeń |
| `day_of_week` | SMALLINT | Dzień tygodnia |
| `start_time` | TIME | Godzina rozpoczęcia |
| `start_date` | DATE | Data rozpoczęcia cyklu |
| `end_date` | DATE, NULL | Data zakończenia cyklu |
| `status` | VARCHAR(20) | Status cyklu |
| `created_at` | TIMESTAMP | Data utworzenia |

Dodatkowo w tabeli `reservation` można umieścić opcjonalne pole:

`recurring_booking_id BIGINT, FK, NULL`

Pozwala to powiązać poszczególne lekcje z cyklem.

## 2.6. `conversation` – konwersacje

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator konwersacji |
| `student_id` | BIGINT, FK | Uczeń lub rodzic |
| `tutor_id` | BIGINT, FK | Korepetytor |
| `created_at` | TIMESTAMP | Data rozpoczęcia |

## 2.7. `message` – wiadomości

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator wiadomości |
| `conversation_id` | BIGINT, FK | Konwersacja |
| `sender_id` | BIGINT, FK | Nadawca |
| `content` | TEXT | Treść wiadomości |
| `created_at` | TIMESTAMP | Data wysłania |
| `read_at` | TIMESTAMP, NULL | Data odczytania |

## 2.8. `payment` – płatności

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator płatności |
| `reservation_id` | BIGINT, FK | Rezerwacja |
| `payer_id` | BIGINT, FK | Płatnik |
| `amount` | DECIMAL(12,2) | Kwota |
| `currency` | VARCHAR(3) | Waluta, np. PLN |
| `payment_provider` | VARCHAR(50) | Operator płatności |
| `external_payment_id` | VARCHAR(255), NULL | Identyfikator u operatora |
| `status` | VARCHAR(20) | Status płatności |
| `created_at` | TIMESTAMP | Data utworzenia |
| `paid_at` | TIMESTAMP, NULL | Data opłacenia |

# 3. Podsumowanie

| Obszar | Tabele |
|---|---|
| Użytkownicy | `user`, `tutor_profile` |
| Katalog korepetycji | `subject`, `education_level`, `tutor_offer` |
| Dostępność | `availability`, `availability_exception` |
| Rezerwacje | `reservation`, `reservation_status_history`, `reschedule_request`, `recurring_booking` |
| Powiadomienia | `notification` |
| Opinie | `review` |
| Komunikacja | `conversation`, `message` |
| Płatności | `payment` |

**Łącznie: 16 tabel (8 podstawowych i 8 dodatkowych).**

# 4. Najważniejsze relacje

| Relacja | Krotność |
|---|---|
| User → TutorProfile | 1:0..1 |
| TutorProfile → TutorOffer | 1:N |
| Subject → TutorOffer | 1:N |
| EducationLevel → TutorOffer | 1:N |
| TutorProfile → Availability | 1:N |
| TutorProfile → AvailabilityException | 1:N |
| TutorOffer → Reservation | 1:N |
| User → Reservation | 1:N |
| Reservation → ReservationStatusHistory | 1:N |
| Reservation → RescheduleRequest | 1:N |
| Reservation → Review | 1:0..1 |
| RecurringBooking → Reservation | 1:N |
| User → Notification | 1:N |
| Conversation → Message | 1:N |
| Reservation → Payment | 1:N |

# 5. Najważniejsze ograniczenia integralności

Przy implementacji należy uwzględnić:

1. Unikalność adresu `user.email`.
2. Jeden profil korepetytora na użytkownika.
3. Możliwość rezerwacji wyłącznie aktywnych ofert zweryfikowanych korepetytorów.
4. Dodatnią cenę i czas trwania lekcji.
5. Warunek `start_at < end_at` dla rezerwacji.
6. Brak możliwości rezerwowania terminów z przeszłości.
7. Rezerwacja musi mieścić się w dostępności korepetytora i nie może kolidować z blokadami.
8. Dwie aktywne rezerwacje tego samego korepetytora nie mogą nachodzić na siebie.
9. Przy sprawdzaniu konfliktów należy uwzględniać zarówno rezerwacje oczekujące, jak i potwierdzone, jeśli oczekujące blokują termin.
10. Odrzucone i anulowane rezerwacje nie powinny blokować dostępności.
11. Zmiana terminu wymaga ponownego sprawdzenia dostępności.
12. Użytkownik może anulować wyłącznie własną rezerwację, a korepetytor rezerwację dotyczącą jego oferty.
13. Wystawienie opinii jest możliwe wyłącznie po zrealizowaniu lekcji.
14. Jedna rezerwacja może posiadać maksymalnie jedną opinię.
15. Użytkownik może przeglądać wiadomości wyłącznie z konwersacji, w których uczestniczy.
16. Akceptowanie rezerwacji i zmiana terminu powinny być wykonywane transakcyjnie, aby zapobiec konfliktom przy równoczesnych operacjach.

# 6. Mechanizm sprawdzania dostępności

Najważniejszym elementem aplikacji jest poprawne wyznaczanie wolnych terminów korepetytora.

## 6.1. Przedziały czasowe

Każda rezerwacja zajmuje przedział:

\[
[start\_at,\ end\_at).
\]

Przyjęcie przedziałów półotwartych pozwala na planowanie kolejnych lekcji bez przerwy.

Przykład:

- Lekcja A: 15:00–16:00.
- Lekcja B: 16:00–17:00.

Takie rezerwacje nie kolidują ze sobą.

## 6.2. Warunek konfliktu

Dwie rezerwacje A i B kolidują, jeżeli:

\[
A_{start}<B_{end}
\quad\land\quad
A_{end}>B_{start}.
\]

Przykład:

- Lekcja A: 15:00–16:30.
- Lekcja B: 16:00–17:00.

Przedziały nakładają się, więc druga rezerwacja nie może zostać zaakceptowana.

## 6.3. Algorytm wyznaczania wolnych terminów

1. Pobierz standardowy harmonogram korepetytora dla wybranego dnia.
2. Uwzględnij dodatkowe okresy dostępności.
3. Odejmij okresy niedostępności i blokady.
4. Pobierz istniejące rezerwacje blokujące terminy.
5. Odejmij zajęte przedziały czasowe.
6. Wyznacz możliwe godziny rozpoczęcia lekcji, uwzględniając czas trwania wybranej oferty.
7. Wyświetl dostępne terminy w kalendarzu.

Przykład:

Korepetytor jest dostępny od 15:00 do 20:00.

Istnieją rezerwacje:

- 15:00–16:00,
- 17:00–18:30.

Dla lekcji trwającej 60 minut, przy terminach rozpoczynających się co 30 minut, dostępne godziny rozpoczęcia to:

- 16:00,
- 18:30,
- 19:00.

## 6.4. Zapobieganie podwójnym rezerwacjom

Samo sprawdzenie dostępności przed zapisaniem rezerwacji nie wystarcza, ponieważ dwóch użytkowników może jednocześnie wybrać ten sam termin.

Zalecane rozwiązania:

- Transakcje bazodanowe.
- Blokowanie odpowiednich rekordów podczas rezerwacji.
- Ponowne sprawdzanie konfliktów wewnątrz transakcji.
- W PostgreSQL możliwość zastosowania ograniczenia `EXCLUDE` na nakładające się przedziały czasowe.

Dla PostgreSQL warto rozważyć dodanie `tutor_id` bezpośrednio do tabeli `reservation`, aby ułatwić egzekwowanie ograniczenia braku nakładających się terminów na poziomie bazy danych. Pole to musi pozostawać zgodne z właścicielem wybranej oferty.

# 7. Proponowane etapy realizacji projektu

## Etap I – podstawowa wersja (MVP)

Tabele:

- `user`
- `tutor_profile`
- `subject`
- `education_level`
- `tutor_offer`
- `availability`
- `availability_exception`
- `reservation`

Zakres:

- Rejestracja i logowanie.
- Profile korepetytorów.
- Zarządzanie przedmiotami i poziomami nauczania.
- Definiowanie ofert korepetycji.
- Ustalanie harmonogramu dostępności.
- Wyszukiwanie korepetytorów.
- Przeglądanie dostępnych terminów.
- Rezerwowanie i anulowanie lekcji.
- Potwierdzanie i odrzucanie rezerwacji.
- Podstawowy panel administratora.

## Etap II – logika biznesowa i komunikacja

Tabele:

- `notification`
- `reservation_status_history`
- `reschedule_request`
- `review`
- `conversation`
- `message`

Zakres:

- Powiadomienia o rezerwacjach.
- Historia zmian statusów.
- Proponowanie i akceptowanie nowych terminów.
- Oceny i opinie.
- Komunikacja między uczniem a korepetytorem.
- Statystyki liczby i wartości zrealizowanych lekcji.

## Etap III – funkcjonalności dodatkowe

Tabele:

- `recurring_booking`
- `payment`

Zakres:

- Lekcje cykliczne.
- Integracja z operatorem płatności.
- Raporty finansowe.
- Eksport do kalendarza iCalendar.
- Przypomnienia e-mail.
- Rozbudowany kalendarz interaktywny.

# 8. Możliwe rozszerzenie – konta rodziców i uczniów

W podstawowym modelu pole `reservation.student_id` wskazuje użytkownika dokonującego rezerwacji.

Jeśli system ma umożliwiać rodzicom rezerwowanie lekcji dla dzieci, warto rozdzielić osobę rezerwującą od uczestnika lekcji.

### Dodatkowa tabela `student_profile`

| Pole | Typ | Opis |
|---|---|---|
| `id` | BIGINT, PK | Identyfikator ucznia |
| `user_id` | BIGINT, FK, NULL | Konto ucznia, jeśli istnieje |
| `guardian_id` | BIGINT, FK, NULL | Konto rodzica lub opiekuna |
| `first_name` | VARCHAR(100) | Imię ucznia |
| `last_name` | VARCHAR(100) | Nazwisko ucznia |
| `education_level_id` | BIGINT, FK, NULL | Poziom nauczania |
| `created_at` | TIMESTAMP | Data utworzenia |

W tabeli `reservation` należy wtedy rozróżnić:

| Pole | Typ | Opis |
|---|---|---|
| `booked_by_id` | BIGINT, FK | Użytkownik dokonujący rezerwacji |
| `student_profile_id` | BIGINT, FK | Uczeń uczestniczący w lekcji |

W tym wariancie pole `student_id` zostaje zastąpione powyższymi polami.

Rozwiązanie pozwala jednemu rodzicowi zarządzać lekcjami kilkorga dzieci. W pełnej wersji systemu warto dodatkowo wprowadzić relację wiele-do-wielu między opiekunami a uczniami, aby obsługiwać więcej niż jednego opiekuna.

# 9. Rekomendacje implementacyjne

Dla aplikacji realizowanej w Symfony proponuję:

- **Symfony Security** – uwierzytelnianie i role użytkowników.
- **Doctrine ORM** – encje, relacje i migracje bazy danych.
- **Symfony Voters** – kontrola dostępu do rezerwacji i profili.
- **Symfony Validator** – walidacja formularzy i danych.
- **Symfony Workflow** – zarządzanie statusami rezerwacji.
- **Symfony Messenger** – asynchroniczne powiadomienia.
- **PostgreSQL** – relacyjna baza danych z możliwością stosowania ograniczeń dla przedziałów czasowych.
- **FullCalendar** – interaktywny kalendarz dostępności i rezerwacji.

**Najważniejszym elementem projektu jest poprawne zaimplementowanie mechanizmu rezerwacji lekcji, uwzględniającego harmonogram korepetytora, wyjątki dostępności, czas trwania zajęć, konflikty terminów oraz współbieżne próby rezerwacji.**





 
