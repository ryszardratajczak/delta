# Delta

[![CI][ci-badge]][ci]

[ci-badge]: https://github.com/ryszardratajczak/delta/actions/workflows/ci.yml/badge.svg
[ci]: https://github.com/ryszardratajczak/delta/actions/workflows/ci.yml

Mała aplikacja webowa do składania zamówień na produkty z magazynu: lista produktów z wyszukiwarką, koszyk, zapis
zamówienia ze zmniejszeniem stanów magazynowych i lista zapisanych zamówień.

## Stack

- PHP 8.5, Symfony 8.1, API Platform 5.0, Doctrine ORM
- MySQL 8.4
- React 19, TypeScript, Vite
- PHPUnit, PHPStan, PHP CS Fixer, Vitest, React Testing Library, oxlint
- Docker Compose, Makefile

## Uruchomienie

Wymagane: Docker z Docker Compose v2 (Docker Engine 25 lub nowszy) i `make`. PHP, Composer, Node.js i MySQL działają
w kontenerach.

```bash
git clone https://github.com/ryszardratajczak/delta.git
cd delta
make init # buduje kontenery, instaluje zależności, migruje bazę, ładuje przykładowe produkty, uruchamia testy
```

| Usługa  | Adres                                  |
|:--------|:---------------------------------------|
| sklep   | http://localhost:5190                  |
| obsługa | http://localhost:5190/admin/zamowienia |
| swagger | http://localhost:8090/api/docs         |
| mysql   | localhost:3390                         |

Porty są inne niż domyślne, żeby nie kolidowały z innymi projektami uruchomionymi lokalnie. Pierwsze cyfry oznaczają
usługę (80 – www, 51 – Vite, 33 – MySQL), a dwie ostatnie projekt. Gdy porty są zajęte, końcówkę zmienia zmienna
`PORT_SUFFIX` (zawsze dwie cyfry), np. `PORT_SUFFIX=91 make up` daje porty 8091, 5191 i 3391. Można ją też wpisać do
pliku `.env` obok `docker-compose.yml`.

## Funkcje

1. **Lista produktów** z nazwą, SKU, ceną netto i brutto oraz stanem magazynowym, z wyszukiwaniem po nazwie lub SKU.
2. **Koszyk:** dodawanie produktów, zmiana liczby sztuk, usuwanie, podsumowanie netto i brutto (VAT 23%).
3. **Zapis zamówienia** asynchronicznie (`fetch`, bez przeładowania strony), w jednej transakcji ze zmniejszeniem
   stanów magazynowych.
4. **Lista zamówień** z datą, pozycjami, liczbą sztuk, cenami i wartością zamówienia.

Układ wzorowany na sklep.delta.poznan.pl:

- **Sklep (`/`):** u góry jedna wyszukiwarka, pod nią lista produktów albo koszyk, z boku podgląd koszyka (trzy
  ostatnio dodane pozycje, netto, brutto) z przyciskiem otwierającym cały koszyk. Wpisanie tekstu w wyszukiwarkę
  wraca do listy produktów. W koszyku „−” i „+” zmieniają liczbę sztuk, a „Usuń” usuwa pozycję; sumy liczą się od
  razu. Koszyk przetrwa odświeżenie strony (`localStorage`).
- **Obsługa (`/admin/zamowienia`):** wszystkie zamówienia. Bez logowania, bo zadanie go nie wymaga.
- Gdy przy zapisie zabraknie towaru (ktoś inny kupił go w międzyczasie), koszyk pokazuje braki i przycisk
  „Dopasuj koszyk do dostępnych”.

## Model danych

```
products     id, name, sku UNIQUE, net_price INT, stock INT
             CHECK (net_price >= 0), CHECK (stock >= 0)
orders       id, created_at, vat_rate INT, total_net BIGINT, total_gross BIGINT
             CHECK (vat_rate >= 0), CHECK (total_net >= 0)
order_items  id, order_id → orders, product_id → products, quantity INT, unit_net_price INT
             UNIQUE (order_id, product_id), CHECK (quantity > 0), CHECK (unit_net_price >= 0)
```

- Tabele mają nazwy w liczbie mnogiej, bo `ORDER` jest słowem zarezerwowanym w MySQL.
- `order_items.unit_net_price` to **cena z chwili zamówienia**. Późniejsza zmiana ceny produktu nie zmienia wartości
  zapisanych zamówień.
- `orders` zapamiętuje stawkę VAT i sumy z chwili zapisu z tego samego powodu.
- `CHECK (stock >= 0)` jest ostatnią linią obrony: nawet błąd w kodzie nie zapisze ujemnego stanu.
- Sumy zamówienia są `BIGINT`: `INT` kończy się na 21 474 836,47 zł.

## Pieniądze i VAT

- Wszystkie kwoty są liczbami całkowitymi **w groszach**: w bazie, w PHP, w JSON-ie API i w JavaScripcie
  (`1299` = 12,99 zł). Nie ma floatów ani konwersji tekstu na liczbę.
- VAT jest liczony od **sumy netto zamówienia**, z zaokrągleniem połówek w górę:
  `total_gross = intdiv(total_net * (100 + vat_rate) + 50, 100)`.
- Front liczy podgląd koszyka tym samym wzorem. Po zapisie pokazuje kwoty zwrócone przez backend, który jest
  źródłem prawdy.

## API

| Metoda | Adres                      | Opis                                                    |
|:-------|:---------------------------|:--------------------------------------------------------|
| GET    | `/api/products?q=<tekst>`  | lista produktów, opcjonalnie z wyszukiwaniem            |
| POST   | `/api/orders`              | zapis zamówienia                                        |
| GET    | `/api/orders`              | lista zamówień z pozycjami, od najnowszych              |

Przykład zapisu zamówienia:

```bash
curl -s -X POST http://localhost:8090/api/orders \
  -H 'Content-Type: application/json' \
  -d '{"items": [{"productId": 1, "quantity": 2}, {"productId": 3, "quantity": 1}]}'
```

### Wyszukiwanie

Tekst z `q` jest szukany w nazwie **lub** SKU. Wyniki są posortowane od najlepszego dopasowania:

1. dokładne trafienie (np. cały SKU),
2. nazwa lub SKU zaczyna się od szukanego tekstu,
3. nazwa lub SKU zawiera szukany tekst,

a w każdej grupie alfabetycznie po nazwie. Kolacja `utf8mb4_0900_ai_ci` ignoruje wielkość liter i polskie znaki:
`zolw` znajdzie „Żółw”.

### Walidacja i błędy

| Sytuacja                                        | Odpowiedź |
|:------------------------------------------------|:----------|
| zamówienie zapisane                             | `201`     |
| niepoprawny JSON                                | `400`     |
| pusta lista pozycji                             | `422`     |
| liczba sztuk nie jest dodatnią liczbą całkowitą | `422`     |
| nieistniejący produkt                           | `422`     |
| ten sam produkt dwa razy                        | `422`     |
| za mało sztuk w magazynie                       | `409`     |

Przy błędzie nic nie jest zapisywane. Każdy błąd to
[RFC 9457 Problem Details](https://www.rfc-editor.org/rfc/rfc9457.html) (`application/problem+json`): `type` w
postaci `urn:delta:problem:<kod>`, po którym klient rozpoznaje błąd, `title`, `status` i `detail` dla człowieka.

- **`422`** (`validation_failed`): lista `errors`, po jednym wpisie na każdą złą wartość: `pointer` do pola w treści
  (JSON Pointer, np. `/items/1/productId`) albo `parameter` w adresie (np. `q`), `detail` i `code`: `too_few`,
  `not_positive`, `invalid_type`, `not_unique`, `order.product_not_found`, `too_long`.
- **`409`** (`order.insufficient_stock`): lista `shortages`, dla każdego brakującego produktu liczba zamówionych
  i dostępnych sztuk.
- Inne błędy, także nieznany adres czy niedozwolona metoda: `http.<status>`, np. `urn:delta:problem:http.404`.

```json
{
  "type": "urn:delta:problem:order.insufficient_stock",
  "title": "Insufficient stock",
  "status": 409,
  "detail": "Not enough in stock: KD3561 (requested 1, available 0).",
  "shortages": [{"productId": 7, "sku": "KD3561", "requested": 1, "available": 0}]
}
```

Ten sam produkt dwa razy w jednym żądaniu daje `422`, a nie ciche scalenie, bo najpewniej oznacza błąd klienta.
Koszyk w React trzyma pozycje jako mapę po `productId`, więc front duplikatu nie wyśle: ponowne dodanie produktu
zwiększa liczbę sztuk w istniejącej pozycji. Front sprawdza też liczbę sztuk (dodatnia liczba całkowita, nie więcej
niż na stanie), ale tylko dla wygody użytkownika: rozstrzyga backend. Komunikaty dla użytkownika front buduje z `type`
i pól błędu (np. `shortages`), a nie z angielskiego `detail`.

## Spójność i współbieżność

Zapis zamówienia i zmniejszenie stanów to jedna transakcja:

1. Produkty z zamówienia są blokowane `SELECT … FOR UPDATE`, **posortowane po id**: dwie transakcje blokują wiersze w
   tej samej kolejności, więc nie zakleszczą się.
2. Po zablokowaniu stan jest sprawdzany i zmniejszany, a zamówienie zapisywane.
3. Commit zdejmuje blokady.

Gdy dwie osoby jednocześnie zamawiają ostatnią sztukę, druga transakcja czeka na zwolnienie blokady, widzi już
zmniejszony stan i dostaje `409`. Sprawdza to test `OrderRaceTest`: osiem osobnych procesów zamawia tę samą ostatnią
sztukę w tej samej chwili i dokładnie jeden ją dostaje. Bez blokady ten test nie przechodzi: procesy sprzedają
sztukę kilka razy albo MySQL przerywa część z nich zakleszczeniem (klucz obcy z `order_items` blokuje wiersz produktu
do odczytu, a `UPDATE` stanu potrzebuje blokady do zapisu).

Transakcja jest otwierana na połączeniu, a nie przez `EntityManager::wrapInTransaction()`: ta druga zamyka
EntityManagera przy każdym wyjątku, a odmowa `409` to zwykła odpowiedź, nie awaria.

Przed podwójnym kliknięciem „Zapisz” chroni zablokowanie przycisku na czas trwania żądania. To zabezpieczenie
działa tylko w naszym froncie: nie chroni przed ponowieniem żądania po timeoucie ani przed innym klientem API.

Docelowe rozwiązanie (niezrealizowane) to **Idempotency-Key**
([szkic IETF](https://datatracker.ietf.org/doc/draft-ietf-httpapi-idempotency-key-header/)):

1. Front generuje dla koszyka losowy UUID (`crypto.randomUUID()`) i wysyła go w nagłówku `Idempotency-Key`. Każda
   zmiana koszyka daje nowy klucz, a ponowienie tego samego koszyka wysyła ten sam.
2. Tabela `orders` zapamiętuje klucz z `UNIQUE` oraz skrót treści żądania.
3. Ten sam klucz z tą samą treścią zwraca istniejące zamówienie zamiast tworzyć drugie. Ten sam klucz z inną treścią
   to błąd klienta.
4. Gdy dwa żądania z tym samym kluczem przyjdą jednocześnie, drugie odrzuci `UNIQUE` w bazie, a API zwróci
   zamówienie zapisane przez pierwsze.

## Testy

```bash
make test      # PHPUnit z podsumowaniem pokrycia, PHPStan, PHP CS Fixer, TypeScript, oxlint, Vitest
make coverage  # pokrycie testami jako HTML: backend/var/coverage/index.html, frontend/coverage/index.html
```

Każdy test API zaczyna od czystej bazy z przykładowymi produktami. CI (GitHub Actions) uruchamia te same sprawdzenia
przy każdym pushu i pull requeście.

## Dalszy rozwój

- **Idempotency-Key** przy zapisie zamówienia, opisany w sekcji „Spójność i współbieżność”.
- Koszyk po stronie serwera z rezerwacją stanów na określony czas.
- Statusy zamówienia (np. anulowanie z przywróceniem stanu magazynowego).
- Kopia nazwy i SKU produktu w pozycji zamówienia, tak jak ceny: zmiana produktu nie zmieni historii zamówień,
  a produkt będzie można usunąć bez utraty danych zamówień.
- Stronicowanie list.
- Zarządzanie produktami i użytkownicy: logowanie, rola obsługi dla `/admin` i `GET /api/orders`, klient widzi tylko
  swoje zamówienia.

## Czas wykonania

Około 7–8 godzin.

## Użycie narzędzi AI

Projekt powstał z Claude Code (model Claude Opus 5.5):

- **Moje:** wybór stacku i zakresu (MySQL zgodnie z treścią, minimum bez logowania i stronicowania), decyzje
  projektowe (kwoty w groszach, VAT od sumy, 422 dla duplikatu produktu zamiast scalania, blokada `FOR UPDATE`,
  rezygnacja z rezerwacji w koszyku, układ strony wzorowany na sklep.delta.poznan.pl), Code Review, poprawki.
- **AI:** generowanie kodu.
- **Weryfikacja:** testy automatyczne (PHPUnit, Vitest, test wyścigu w osobnych procesach), PHPStan na najwyższym
  poziomie, testy manualne.
