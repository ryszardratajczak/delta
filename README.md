# Delta

Mała aplikacja webowa do składania zamówień na produkty z magazynu: lista produktów z wyszukiwarką, koszyk, zapis
zamówienia ze zmniejszeniem stanów magazynowych i lista zapisanych zamówień.

## Stack

- PHP 8.5, Symfony 8.1, API Platform 5.0, Doctrine ORM
- MySQL 8.4
- React 19, TypeScript, Vite
- PHPUnit, PHPStan, PHP CS Fixer
- Docker Compose, Makefile

TypeScript jest kompilowany do JavaScriptu. Logowania nie ma, bo zadanie go nie wymaga.

## Uruchomienie

> Docelowo. Polecenia powstaną razem ze szkieletem aplikacji.

```bash
git clone <repo>
cd Delta
make init      # buduje kontenery, instaluje zależności, migruje bazę, ładuje przykładowe produkty, uruchamia testy
```

| Usługa  | Adres                          |
|:--------|:-------------------------------|
| react   | http://localhost:5190          |
| swagger | http://localhost:8090/api/docs |
| mysql   | localhost:3390                 |

Porty są inne niż domyślne, żeby nie kolidowały z innymi projektami uruchomionymi lokalnie. Pierwsze cyfry oznaczają
usługę (80 – www, 51 – Vite, 33 – MySQL), a dwie ostatnie projekt. Gdy porty są zajęte, końcówkę zmienia zmienna
`PORT_SUFFIX` (zawsze dwie cyfry), np. `PORT_SUFFIX=91 make up` daje porty 8091, 5191 i 3391. Można ją też wpisać do
pliku `.env` obok `docker-compose.yml`.

## Funkcje

1. **Lista produktów** z nazwą, SKU, ceną netto i stanem magazynowym oraz wyszukiwaniem po nazwie lub SKU.
2. **Koszyk:** dodawanie produktów, zmiana liczby sztuk, usuwanie, podsumowanie netto i brutto (VAT 23%).
3. **Zapis zamówienia** asynchronicznie (`fetch`, bez przeładowania strony), w jednej transakcji ze zmniejszeniem
   stanów magazynowych.
4. **Lista zamówień** z datą, pozycjami, liczbą sztuk, cenami i wartością zamówienia.

## Model danych

```
products     id, name, sku UNIQUE, net_price INT, stock INT              CHECK (net_price >= 0), CHECK (stock >= 0)
orders       id, created_at, vat_rate, total_net, total_gross
order_items  id, order_id → orders, product_id → products, quantity, unit_net_price
             UNIQUE (order_id, product_id), CHECK (quantity > 0)
```

- Tabele mają nazwy w liczbie mnogiej, bo `ORDER` jest słowem zarezerwowanym w MySQL.
- `order_items.unit_net_price` to **cena z chwili zamówienia**. Późniejsza zmiana ceny produktu nie zmienia wartości
  zapisanych zamówień.
- `orders` zapamiętuje stawkę VAT i sumy z chwili zapisu z tego samego powodu.
- `CHECK (stock >= 0)` jest ostatnią linią obrony: nawet błąd w kodzie nie zapisze ujemnego stanu.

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

| Sytuacja                                                                                     | Odpowiedź |
|:---------------------------------------------------------------------------------------------|:----------|
| zamówienie zapisane                                                                          | `201`     |
| niepoprawny JSON                                                                             | `400`     |
| pusta lista, liczba sztuk nie jest dodatnią liczbą całkowitą, nieistniejący produkt, ten sam produkt dwa razy | `422`     |
| za mało sztuk w magazynie                                                                    | `409`     |

Przy błędzie nic nie jest zapisywane. Każdy błąd to
[RFC 9457 Problem Details](https://www.rfc-editor.org/rfc/rfc9457.html) (`application/problem+json`), a `type` ma
postać `urn:delta:problem:<kod>`. Błąd walidacji zawiera listę `errors` z polem, którego dotyczy (`pointer`, np.
`/items/2/productId`), i kodem błędu.

Ten sam produkt dwa razy w jednym żądaniu daje `422`, a nie ciche scalenie, bo najpewniej oznacza błąd klienta.
Koszyk w React trzyma pozycje jako mapę `productId → liczba sztuk`, więc front duplikatu nie wyśle: ponowne dodanie
produktu zwiększa liczbę sztuk w istniejącej pozycji.

## Spójność i współbieżność

Zapis zamówienia i zmniejszenie stanów to jedna transakcja:

1. Produkty z zamówienia są blokowane `SELECT … FOR UPDATE`, **posortowane po id**: dwie transakcje blokują wiersze w
   tej samej kolejności, więc nie zakleszczą się.
2. Po zablokowaniu stan jest sprawdzany i zmniejszany, a zamówienie zapisywane.
3. Commit zdejmuje blokady.

Gdy dwie osoby jednocześnie zamawiają ostatnią sztukę, druga transakcja czeka na zwolnienie blokady, widzi już
zmniejszony stan i dostaje `409`.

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
make test      # PHPUnit (testy API na czystej bazie), PHPStan, PHP CS Fixer, testy frontu
```

## Dalszy rozwój

- **Idempotency-Key** przy zapisie zamówienia, opisany w sekcji „Spójność i współbieżność”.
- Koszyk po stronie serwera z rezerwacją stanów na określony czas.
- Statusy zamówienia (np. anulowanie z przywróceniem stanu magazynowego).
- Kopia nazwy i SKU produktu w pozycji zamówienia, tak jak ceny: zmiana produktu nie zmieni historii zamówień,
  a produkt będzie można usunąć bez utraty danych zamówień.
- Stronicowanie list.
- Zarządzanie produktami i użytkownicy.

## Czas wykonania

> Do uzupełnienia na końcu.

## Użycie narzędzi AI

> Do uzupełnienia na końcu: przy jakich elementach i w jaki sposób.
