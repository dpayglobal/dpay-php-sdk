# Changelog

Wszystkie istotne zmiany w tym projekcie są dokumentowane w tym pliku.
Format oparty na [Keep a Changelog](https://keepachangelog.com/pl/1.1.0/),
wersjonowanie zgodne z [SemVer](https://semver.org/lang/pl/).

## [Unreleased]

## [0.3.0] - 2026-11-19

Wersja dogania dokumentację API dpay (OpenAPI 1.6.0) i działa z obecnym API - nie wymaga nowego wydania API.

### Breaking

- **BREAKING** `refunds->checkAvailability()` zwraca `RefundAvailability` (niedostępny) zamiast rzucać wyjątek
  dla każdej odpowiedzi 4xx z kluczem `refund`, w tym 404 (transakcja nie istnieje, wcześniej
  `NotFoundException`) i 423 (zwrot przez BOK dpay). Przyczynę rozróżnia `getHttpStatus()`. Rozstrzyga treść
  odpowiedzi, nie lista kodów. Nadal rzucają: 401 "Unauthorized request" (`AuthenticationException`), każda
  odpowiedź bez klucza `refund` - tak API odpowiada na 422 (walidacja) i 429 (limit zapytań) - oraz każde 5xx.
- **BREAKING** Waluta kwoty trafia do `currency_code`: `Money` w walucie innej niż PLN wysyła `currency_code`
  bez `withCurrencyCode()` (wcześniej np. `Money::of(49900, 'CZK')` rejestrowało 499.00 w walucie domyślnej
  serwisu). `withCurrencyCode()` i `withPhoneNumber()` rzucają `InvalidArgumentException`, gdy waluta różni się
  od waluty kwoty - dla MB WAY użyj `Money::of($grosze, Currency::EUR)` zamiast `Money::pln()`. Kwota w PLN
  bez jawnego kodu wysyła body jak dotąd (bez `currency_code`).
- **BREAKING** `IpnVerifier::constructEvent()` przyjmuje IPN `alias_update` (wcześniej rzucał
  `SignatureVerificationException` "Invalid IPN payload"). Przychodzi on na `url_ipn`, gdy rejestracja nie miała
  `alias_ipn_url` - obsługa, która oznacza zamówienie jako opłacone bez sprawdzenia `isTransfer()`, potraktowałaby
  zmianę aliasu (np. `ALIAS_DECLINED`) jak wpłatę. Dla `alias_update` `getAmount()` jest puste, a `getEmail()`,
  `getCustom()` i `getAttempt()` zwracają null/0 (te pola nie są podpisane).

### Added

- **dpay Connect** - `DPay\Connect\ConnectClient` dla platform działających w imieniu sprzedawców (klucz API partnera
  zamiast nazwy serwisu i Secret Hash):
  - `consents`, `onboarding` (szkic, segmenty danych, dokumenty, beneficjenci, `finalize()`), `invitations`
    i `activation`;
  - `merchants`: lista, saldo, transakcje, rozliczenia i `accountFrame()`; listy mają `list()` ze stronami
    (`CursorPage`) i `iterate()`;
  - `payments->register()` w imieniu sprzedawcy - ten sam `RegisterPaymentRequest`, opcjonalna opłata partnera
    `withConnectFee(ConnectFee)`; `DPayClient` odrzuca żądanie z tą opłatą;
  - `refunds->create()` i `preview()` oraz `payouts->create()`; nieudany zwrot i nieudana wypłata (HTTP 409)
    to wynik, nie wyjątek;
  - klucz idempotencji jest wymaganym argumentem, a `RegisteredPayment::isIdempotentReplay()`
    i `PaymentRejectedException::isIdempotentReplay()` rozpoznają odpowiedź powtórzoną (`Idempotent-Replay`).
- Webhooki partnera: 9 typów zdarzeń w `WebhookEventType::PARTNER` oraz `WebhookEvent::getMerchant()`,
  `getReverification()`, `getAuthorization()`, `getConnectSellerAgreement()`, `getInvitation()`
  i `getPartnerPayout()`. API zdarzeń i `WebhookTarget` przyjmują nadal tylko typy sprzedawcy.
- `ApiErrorException::getErrorCode()` i komunikat także z błędu zagnieżdżonego `{"error": {"code", "message"}}`.
- `tests/Fixtures/connect_vectors.json`: wspólne przypadki dpay Connect dla wszystkich SDK dpay (żądania,
  odpowiedzi, błędy i webhooki; format w kluczu `_format`).
- IPN `alias_update` (BLIK OneClick i płatności cykliczne): `IpnVerifier::constructEvent()` weryfikuje podpis
  `sha256(id . hash . type . version)`, `IpnType::ALIAS_UPDATE`, `IpnEvent::isAliasUpdate()`
  i `getAliasUpdate()` (`AliasUpdate` ze stałymi `change_type`, `alias_type` i `alias_status`).
- `CardError` (code, declineCode, declineMessage): `CardPaymentException::getCardError()` z obiektu `error`
  odmowy karty oraz `ApiErrorException::getCardError()` i `getTransactionId()` z pól `cardError`
  i `transactionId` błędu Payments API (np. odrzucone pobranie na zapisanej karcie).
- `$dpay->payouts->list()` i `iterate()` (`POST /api/v1/pbl/withdraws`, filtry `date_from`, `date_to`,
  `state`, `type`, strony do 200; nieznany filtr lub wartość złego typu rzuca `InvalidArgumentException`)
  oraz `detailsFull()` (`POST /api/v1/pbl/withdraws/details/full`: nagłówek,
  sumy całego rozliczenia i pozycje z `payment_id`, `custom`, `ipksef`, strony do 500); modele `PayoutPage`,
  `PayoutListItem`, `PayoutSettlement`, `SettlementPosition`, `PageMeta`, `PayoutState`, `PayoutType`.
- `PayoutDetails::getCurrency()` (z `currency_code`, PLN gdy go brak), `getExportDate()` i `isPaysafecard()`
  (prawda tylko dla liczby całkowitej JSON `1`, jak `PayoutListItem::isDeclined()`).
- `refunds->create()`: opcjonalny piąty argument `$messageId` - nagłówek `DigitalPayments-PSP-Message-ID`
  (tytuł przelewu `dpay.pl zwrot {messageId}`, poza sumą kontrolną).
- `RegisteredPayment::getMultibanco()` (`MultibancoReference`: encja, referencja, kwota, ważność)
  i `getPaidTransaction()` (`RegisteredTransaction` z odpowiedzi "Transaction paid", statusy pending, paid,
  captured, canceled).
- Typowane obiekty webhooków: `WebhookEvent::getPayment()`, `getRefund()`, `getRecurringPayment()`,
  `getPayout()` (`PaymentObject`, `RefundObject`, `RecurringPaymentObject`, `PayoutObject`), `Failure`,
  `DeclineCode` (22 kody odmów dpay) i `FailureCategory`.
- `RecurringRetryResult::isSuccess()` i `RetryRefusal` (kody `errors.retry` odmowy ponowienia).
- `Transaction::getRate()`, `getMinimalFee()`, `getPermanentFee()` i `getUrls()` (`TransactionUrls`).
- `ApplePayRequest::withEmail()` i `CardPaymentResult::getApplePayMerchantSession()` (sesja ApplePayMerchantSession
  z `redirectText` odpowiedzi APPLE_PAY_INIT).
- `RateLimitException::getReset()` (nagłówek `X-RateLimit-Reset`), `Currency::USD` i `Currency::RON`,
  `DeviceInfo::getBrowserJavaEnabled()`.
- `tests/Fixtures/api_vectors.json`: wektory IPN transfer, dcb i alias_update, sum list i szczegółów
  wypłat oraz `server_trim` (przycinanie łańcuchów przez API panelu: wejście, wysłane body, suma kontrolna).

### Changed

- Walidacja przed wysłaniem tego, co API i tak odrzuca (422 lub 400):
  - etykieta `register_blik_alias` (`BlikAliasRegistration`) i `recurring_registration`
    (`RecurringRegistration`) do 35 znaków (limit BLIK, wcześniej 50);
  - `mb_way_direct` wymaga kanału (`withChannel('373')`) i `DeviceInfo` z `withBrowserJavaEnabled()`;
  - kanał bezpośredni wymaga emaila, imienia i nazwiska płatnika oraz `withAcceptTos()`; kanały `tester`,
    `paypal`, `installment` i `paysafecard` są odrzucane;
  - `phone_number` 9-15 znaków, `alias_ipn_url` do 500 znaków;
  - `efaktura` nie łączy się z `blik_code`, `blik_alias`, `register_blik_alias`, płatnościami cyklicznymi
    ani aliasami kart;
  - `PayoutPosition`: IBAN `PL` + 26 cyfr z poprawną sumą kontrolną mod 97 (spacje i małe litery dozwolone)
    i kwota powyżej 0.
- `ApiErrorException::getTransactionId()` przeniesione z `PaymentRejectedException` do klasy bazowej
  (bez zmiany zachowania).
- Pusty identyfikator transakcji w `refunds->create()`, `refunds->checkAvailability()` i `payments->details()`
  rzuca `InvalidArgumentException` (`transaction_id must not be empty`) zamiast wysyłać żądanie, które API
  odrzuca kodem 422.

### Fixed

- Żądania API panelu (`/api/v1/pbl/*`: zwroty, `payments->details()`, `banks->forService()`, wypłaty) wysyłają
  i podpisują każdy łańcuch przycięty tak jak API (globalne `TrimStrings` Laravel 13, `Str::trim()`: białe znaki
  ASCII, NUL, spacje Unicode i znaki niewidoczne, np. U+00A0, U+200B, U+FEFF) - wcześniej identyfikator
  transakcji, powód zwrotu, nazwa serwisu lub data filtra z takim znakiem na brzegu kończyły się 401
  "Unauthorized request". Powód, z którego nic nie zostaje, jest wysyłany jako `""` (API liczy go jako pusty
  segment); pusta po przycięciu nazwa serwisu, identyfikator transakcji lub data filtra rzucają
  `InvalidArgumentException`. Żądania API płatności (`api-payments`) bez zmian.
- Wzorce walidacji kotwiczą koniec ciągu (`\z`) - `$` przepuszczał końcowe `"\n"`: nazwa dodatkowego nagłówka,
  identyfikator zwrotu (`"RET\n"` dawał mylący błąd "Invalid request header"), numer karty, CVV, data ważności,
  daty `YYYY-MM-DD`, kwoty `Money`, kod waluty, kod BLIK, `partner_platform`, częstotliwość płatności cyklicznej,
  `starting_after`, nagłówek `webhook-timestamp` oraz liczby w `Transaction::getMinimalFee()`
  i `getPermanentFee()` (`"30\n"` było czytane jako 30).
- `PayoutDetails::isDirectSettlement()` i `isDeclined()` są prawdziwe tylko dla liczby całkowitej JSON `1`
  (tak wysyła API) - wcześniej także np. dla `"1abc"` czy `true`.

## [0.2.0] - wydanie razem z wdrożeniem API dpay

Wersja wymaga API dpay z tym samym wydaniem (wspólne API płatności cyklicznych, suma kontrolna capture
i anulowania kart). Zmiany łamiące zgodność są oznaczone jako **BREAKING**.

### Added

- `$dpay->recurring` (`RecurringService`): `status()`, `retry()` i `cancel()` płatności cyklicznej
  (`/api/v1_0/payments/recurring/*`), modele `RecurringStatus`, `RecurringRegistrationInfo`, `RecurringRetryResult`.
- `RegisterPaymentRequest::withRecurringRegistration(RecurringRegistration)` - rejestracja płatności cyklicznej
  (modele O, A i M, `terms_url` wymagany) z kodem BLIK klienta.
- `RegisterPaymentRequest::withRecurringAlias()` - obciążenie zapisanej płatności cyklicznej bez kodu BLIK;
  alias wchodzi do sumy kontrolnej. `withClientContext()` - opcjonalne IP i przeglądarka klienta przy obciążeniu.
- Webhooki: `WebhookVerifier::constructEvent()` (Standard Webhooks, podpis `v1`, tolerancja czasu, kilka
  podpisów i sekretów w czasie rotacji), `WebhookEvent`, `WebhookEventType`.
- `$dpay->events` (`EventService`): historia zdarzeń z filtrami, `list()` i `iterate()` po stronach.
- `WebhookTarget` - własny adres zdarzeń w rejestracji płatności (`withWebhook()`), zwrocie (`refunds->create()`)
  i capture karty (`cards->capture()`); `RegisterPaymentRequest::withReference()`.
- `ApiErrorException::getReason()`, `PaymentRejectedException::getErrorDescription()`,
  `RegisteredPayment::getRecurringAlias()` i `getRecurringMethods()`.
- `tests/Fixtures/api_vectors.json` - wspólne wektory sum kontrolnych i podpisów webhooków wszystkich SDK dpay.

### Changed

- **BREAKING** `cards->capture()` i `cards->cancel()` wysyłają `service` i sumę
  `sha256(operacja|service|transaction_id|amount|hash)` - API odrzuca je bez sumy (401).
- **BREAKING** `ReturnUrls`: adres IPN jest opcjonalny (`getIpn(): ?string`); bez niego `url_ipn` nie jest wysyłany,
  a IPN nie przychodzi (wynik przychodzi webhookiem).
- `ErrorMapper` czyta kod błędu z pola `code` (np. `CHECKSUM_REQUIRED`, `WEBHOOK_URL_INVALID`), potem z `errorcode`.
- `ChecksumCalculator::orderedBody()` przyjmuje całe body i spłaszcza obiekty zagnieżdżone (np. `webhook`).

### Removed

- **BREAKING** `BlikService::recurringStatus()`, `BlikRecurringRegistration`, `BlikRecurringStatus`,
  `BlikRecurringRegistrationInfo` i `RegisterPaymentRequest::withRegisterBlikRecurringAlias()` - API usunęło
  te endpointy i pole; użyj `$dpay->recurring` i `withRecurringRegistration()`.
- **BREAKING** `BlikAliasType::PAYID` (aliasy OneClick są tylko `UID`), `TransactionType::BLIK_RECURRING`
  i `TransactionType::BIZUM_DIRECT` (API odrzuca je kodem 422).

### Deprecated

- `IpnType::CAPTURE`, `IpnEvent::isCapture()` i `getCapturePaymentId()` - dpay nie wysyła już IPN typu `capture`;
  użyj zdarzenia `payment.captured`.

## [0.1.1] - 2026-07-22

### Added

- `RefundAvailability::getHttpStatus()` - kod HTTP odpowiedzi jako stabilny wyróżnik przyczyny odmowy
- `Currency::isValid()`

### Changed

- `refunds->checkAvailability()` zwraca wynik biznesowy zamiast wyjątku dla wszystkich
  biznesowych kodów odmowy zwrotu (400, 402, 406, 409, 410, 411 oraz biznesowego 401),
  zgodnie z rzeczywistym zachowaniem API
- Daty w `BlikRecurringRegistration` walidowane w formacie `YYYY-MM-DD`
- Kwoty float w body JSON enkodowane w najkrótszej postaci niezależnie od `serialize_precision`

## [0.1.0] - 2026-07-21

### Added

- Rejestracja płatności (`payments->register`) z pełną macierzą pól, w tym `transactionType`
- Szczegóły transakcji ze zwrotami (`payments->details`)
- Zwroty pełne i częściowe oraz sprawdzanie dostępności zwrotu (`refunds`)
- Lista banków pay-by-link (`banks`)
- BLIK: aliasy OneClick, wyrejestrowanie, status aliasów Recurring, BLIK Level 0 (`blik`)
- Karty S2S: szyfrowanie RSA, płatność OTP/3DS, pre-autoryzacja, capture, anulowanie,
  Google Pay, Apple Pay, DCC (`cards`)
- Szczegóły wypłat 1:1 (`payouts`)
- Weryfikacja podpisów IPN (`IpnVerifier`)
- Hierarchia wyjątków z normalizacją błędów API
