# dpay PHP SDK

Oficjalna biblioteka PHP do integracji z API płatności [dpay.pl](https://dpay.pl).

## Wymagania

- PHP 7.4 lub nowszy (testowane do PHP 8.5)
- Rozszerzenia: `curl`, `json`, `openssl`

## Instalacja

```bash
composer require dpayglobal/dpay-php-sdk
```

## Szybki start

```php
use DPay\DPayClient;
use DPay\Money;
use DPay\Payment\RegisterPaymentRequest;
use DPay\Payment\ReturnUrls;
use DPay\Payment\TransactionType;

$dpay = new DPayClient([
    'service' => 'nazwa_serwisu',
    'secret_hash' => 'twoj_secret_hash',
]);

$payment = $dpay->payments->register(
    RegisterPaymentRequest::create(
        Money::pln(1050),
        TransactionType::TRANSFERS,
        new ReturnUrls(
            'https://twojsklep.pl/sukces',
            'https://twojsklep.pl/blad',
            'https://twojsklep.pl/ipn'
        )
    )
        ->withDescription('Zamówienie #1234')
        ->withCustom('order-1234')
);

if ($payment->getRedirectUrl() !== null) {
    header('Location: ' . $payment->getRedirectUrl());
    exit;
}
```

## Waluta

Waluta płatności to waluta kwoty `Money`. Kwota w innej walucie niż PLN wysyła `currency_code` sama
(od 0.3.0), np. CZK dla banków czeskich, EUR dla MB WAY, Multibanco i banków słowackich. Serwis musi mieć
tę walutę włączoną (PLN, EUR, CZK, USD, RON).

```php
use DPay\Currency;

RegisterPaymentRequest::create(Money::of(49900, Currency::CZK), TransactionType::TRANSFERS, $urls);
```

`withCurrencyCode()` i `withPhoneNumber()` przyjmują tylko walutę kwoty - `Money::pln()` z kodem `EUR` rzuca
`InvalidArgumentException`.

## MB WAY i kanały bezpośrednie

Kanał bezpośredni (`withChannel()`) wymaga emaila, imienia i nazwiska płatnika oraz `withAcceptTos()`.
MB WAY wymaga dodatkowo kanału `373` i pełnego `DeviceInfo` z `withBrowserJavaEnabled()` - SDK sprawdza to
przed wysłaniem (API odpowiedziałoby 422).

```php
use DPay\Currency;
use DPay\Payment\DeviceInfo;
use DPay\Payment\Payer;

$payment = $dpay->payments->register(
    RegisterPaymentRequest::create(Money::of(1250, Currency::EUR), TransactionType::MB_WAY_DIRECT, $urls)
        ->withPhoneNumber('+351912345678', Currency::EUR)
        ->withChannel('373')
        ->withPayer(Payer::create()->withEmail('cliente@example.pt')->withName('Joao', 'Silva'))
        ->withAcceptTos(true)
        ->withDeviceInfo(
            DeviceInfo::create($accept, 'pt-PT', 24, 1080, 1920, 0, $userAgent, 'Win32', '38.72,-9.14', $deviceId, 'Netscape')
                ->withBrowserJavaEnabled(false)
        )
);
```

Multibanco (kanał `390`, EUR) zwraca referencję do pokazania płatnikowi:

```php
$reference = $payment->getMultibanco();   // getEntity(), getReference(), getAmount(), getExpiresAt()
```

## Płatności cykliczne

Rejestracja idzie razem z płatnością kodem BLIK klienta (kwota `0` - sama zgoda, więcej - opłata inicjalna).
Kolejne obciążenia wysyła Twój serwer, bez kodu.

```php
use DPay\Money;
use DPay\Payment\RegisterPaymentRequest;
use DPay\Payment\ReturnUrls;
use DPay\Payment\TransactionType;
use DPay\Recurring\RecurringRegistration;

$urls = new ReturnUrls('https://twojsklep.pl/sukces', 'https://twojsklep.pl/blad');

$registration = $dpay->payments->register(
    RegisterPaymentRequest::create(Money::pln(0), TransactionType::TRANSFERS, $urls)
        ->withBlikCode($kodBlik, $_SERVER['HTTP_USER_AGENT'], $_SERVER['REMOTE_ADDR'])
        ->withRecurringRegistration(
            RecurringRegistration::create('Abonament Premium', RecurringRegistration::MODEL_O, 'https://twojsklep.pl/regulamin')
                ->withAlias('SUB-1234')
        )
);

$charge = $dpay->payments->register(
    RegisterPaymentRequest::create(Money::pln(4999), TransactionType::TRANSFERS, $urls)
        ->withRecurringAlias('SUB-1234')
        ->withDescription('Abonament Premium 10/2026')
);

$status = $dpay->recurring->status('SUB-1234');          // ACTIVE, INACTIVE, UNREGISTERED, EXPIRED, DECLINED
$retry = $dpay->recurring->retry($charge->getTransactionId()); // po odmowie, np. INSUFFICIENT_FUNDS
$dpay->recurring->cancel('SUB-1234', 'Rezygnacja klienta');
```

Obciążenie wiąże alias z sumą kontrolną, a anulowanie ma własną sumę - SDK liczy obie.
Limity API: `status` do 60, `retry` i `cancel` do 30 zapytań na minutę (licznik wspólny z resztą API
płatności z tego adresu IP) - nie odpytuj statusu w pętli, wynik przychodzi webhookiem.
Odmowę ponowienia opisuje `getFieldErrors()['retry']` (stałe `RetryRefusal`).
Zmiany statusu płatności cyklicznej przychodzą też jako IPN `alias_update` (patrz Obsługa IPN).

## Webhooki

Zdarzenia (`payment.succeeded`, `refund.failed`, `recurring_payment.canceled` i inne) są podpisane.
Weryfikuj je na surowym body, przed parsowaniem JSON:

```php
use DPay\Exception\SignatureVerificationException;
use DPay\Webhook\PaymentObject;
use DPay\Webhook\WebhookVerifier;

try {
    $event = WebhookVerifier::constructEvent(
        (string) file_get_contents('php://input'),
        getallheaders(),
        'whsec_...'                     // sekret endpointu z panelu; w czasie rotacji tablica sekretów
    );
} catch (SignatureVerificationException $exception) {
    http_response_code(400);
    exit;
}

$payment = $event->getPayment();        // PaymentObject, null dla innych obiektów
if ($payment !== null && $payment->getStatus() === PaymentObject::STATUS_SUCCEEDED) {
    markOrderAsPaid($payment->getMerchantReference(), $payment->getAmount()); // Money, grosze + waluta
}
$failure = $payment !== null ? $payment->getFailure() : null;
if ($failure !== null && $failure->isRetryable()) {
    // np. DeclineCode::INSUFFICIENT_FUNDS - klient może zapłacić ponownie
}
http_response_code(200);
```

Obiekty: `getPayment()`, `getRefund()`, `getRecurringPayment()`, `getPayout()`; surowa tablica - `getObject()`.

Deduplikuj zdarzenia po `$event->getId()`. Historię zdarzeń (np. po awarii endpointu) pobierzesz przez
`$dpay->events->iterate(['types' => ['payment.succeeded']])`.

Własny adres zdarzeń jednej płatności: `->withWebhook(WebhookTarget::create('https://twojsklep.pl/webhooks'))`
(podpisywany sekretem webhooków serwisu).

## Obsługa IPN

IPN przychodzi tylko wtedy, gdy podasz adres IPN w `ReturnUrls` (IPN `alias_update` także na `withAliasIpnUrl()`).

dpay.pl uznaje IPN za dostarczony wyłącznie, gdy body odpowiedzi to dokładnie `OK`.
Kod HTTP nie jest sprawdzany. Zawsze weryfikuj kwotę z własnym zamówieniem.

```php
use DPay\Exception\SignatureVerificationException;
use DPay\Ipn\IpnEvent;
use DPay\Ipn\IpnVerifier;

try {
    $event = IpnVerifier::constructEvent(
        (string) file_get_contents('php://input'),
        'twoj_secret_hash'
    );

    if ($event->isTransfer()) {
        markOrderAsPaid($event->getId(), $event->getAmount());
    } elseif ($event->isAliasUpdate()) {
        $alias = $event->getAliasUpdate();   // getChangeType(), getAliasType(), getAliasStatus(), ...
    }

    http_response_code(200);
    echo IpnEvent::ACK;
} catch (SignatureVerificationException $exception) {
    http_response_code(400);
    echo 'Invalid signature';
}
```

IPN `alias_update` (zmiana aliasu BLIK OneClick lub płatności cyklicznej) przychodzi na `withAliasIpnUrl()`,
a bez niego na adres IPN. Ma inny podpis (`sha256(id . hash . type . version)`) - `constructEvent()` rozpoznaje
go po `type`, więc zawsze sprawdzaj typ (`isTransfer()`) przed oznaczeniem zamówienia jako opłaconego: `getId()`
to wtedy płatność, która zarejestrowała alias, a `getAmount()` jest puste. Podpis nie obejmuje pól aliasu
(`getAliasUpdate()`) - przed reakcją na zmianę potwierdź stan przez `$dpay->recurring->status()`
lub `$dpay->blik->alias()`.

## Zwroty

```php
use DPay\Money;

$dpay->refunds->create('identyfikator-transakcji');
$dpay->refunds->create('identyfikator-transakcji', Money::pln(500), 'reklamacja');

// Odpowiedź oznacza przyjęcie zwrotu - wynik przychodzi zdarzeniem refund.succeeded / refund.failed
$dpay->refunds->create(
    'identyfikator-transakcji',
    Money::pln(500),
    null,
    \DPay\Webhook\WebhookTarget::create('https://twojsklep.pl/webhooks/zwroty', ['refund.succeeded', 'refund.failed'])
);

// Własny identyfikator zwrotu (nagłówek DigitalPayments-PSP-Message-ID) - tytuł przelewu "dpay.pl zwrot RET-1234"
$dpay->refunds->create('identyfikator-transakcji', Money::pln(500), null, null, 'RET-1234');

$availability = $dpay->refunds->checkAvailability('identyfikator-transakcji');
if ($availability->isAvailable()) {
    // ...
}
```

`checkAvailability()` rozstrzyga po treści odpowiedzi, nie po liście kodów: HTTP 200 i każda odpowiedź 4xx
z kluczem `refund` to wynik (nie wyjątek) - dziś odmowy biznesowe 400, 402, 404 (transakcja nie istnieje), 406,
409, 410, 411, 423 i biznesowe 401; przyczynę rozróżnia `getHttpStatus()`. Wyjątek rzucają: błędna suma kontrolna
(401 "Unauthorized request"), każda odpowiedź bez klucza `refund` - tak API odpowiada na błędy walidacji (422)
i limit zapytań (429) - oraz każde 5xx, także z kluczem `refund`.

Identyfikator transakcji, powód i adres webhooka są wysyłane i podpisywane bez białych i niewidocznych znaków
na brzegach - API panelu przycina je przed sprawdzeniem sumy kontrolnej (patrz [Białe znaki](#białe-znaki-w-api-panelu)).

## Szczegóły transakcji i banki

```php
$transaction = $dpay->payments->details('identyfikator-transakcji');
$transaction->isPaid();
$transaction->getAvailableRefundAmount()->toDecimal();
$transaction->getRefunds();

$transaction->getRate();                 // prowizja, np. "1.49"
$transaction->getUrls();                 // TransactionUrls: getSuccess(), getFail(), getIpn()

$banks = $dpay->banks->forService();
```

## Wypłaty

```php
use DPay\Payout\PayoutState;

foreach ($dpay->payouts->iterate(['date_from' => '2026-08-01', 'state' => PayoutState::PROCESSED]) as $payout) {
    $settlement = $dpay->payouts->detailsFull($payout->getId());
    foreach ($settlement->getPositions() as $position) {
        $position->getPaymentId();   // transakcja z IPN, getCustom(), getNet(), getFee(), getGross()
    }
}
```

`list()` zwraca jedną stronę (`per_page` do 200), `detailsFull()` - sumy całego rozliczenia
(`getSummaryNet()`, `getSummaryCount()`) i stronę pozycji (`per_page` do 500). Filtry `date_from` i `date_to`
to łańcuchy, `state` - liczba całkowita, `type` - łańcuch; wartość innego typu, nieznany filtr i pusta data
rzucają `InvalidArgumentException`.

### Białe znaki w API panelu

API panelu (`refunds`, `payments->details()`, `banks->forService()`, `payouts`) przycina każdy łańcuch żądania
przed sprawdzeniem sumy kontrolnej - spacje, tabulatory i znaki nowej linii, ale też spacje Unicode (np. U+00A0,
U+3000) i znaki niewidoczne (np. U+200B, U+FEFF). SDK wysyła i podpisuje te wartości (także nazwę serwisu)
już przycięte, więc `" 2026-08-01\n"` trafia do API jako `"2026-08-01"`. Identyfikator transakcji, nazwa serwisu
i daty, z których nic nie zostaje, rzucają `InvalidArgumentException` (`transaction_id must not be empty`);
powód zwrotu, z którego nic nie zostaje, jest wysyłany jako pusty.

## dpay Connect

`ConnectClient` jest dla platform (partnerów), które zakładają konta sprzedawcom i działają w ich imieniu. Ma własny
klucz API - bez nazwy serwisu, Secret Hash i sum kontrolnych - i nie zmienia nic w `DPayClient`.

```php
use DPay\Connect\ConnectClient;

$connect = new ConnectClient(['api_key' => 'dp_test_...']);
```

Sprzedawcę wskazuje Twoja referencja (`ref`): litery, cyfry, `.`, `_` i `-`, najwyżej 128 znaków. O trybie (sandbox
czy produkcja) decyduje konto partnera, nie prefiks klucza.

### Onboarding sprzedawcy

```php
$consents = $connect->consents->list();             // pokaż zgody sprzedawcy: getTitle(), getContentMarkdown()

$connect->onboarding->create([
    'partner_external_ref' => 'seller-42',
    'first_name' => 'Jan',
    'last_name' => 'Przykładowy',
    'email' => 'jan@sprzedawca.example',
    'phone' => '500600700',
    'consents' => [1, 2],                           // getId() zaakceptowanych zgód
]);
$connect->onboarding->updateCompany('seller-42', ['has_nip' => true, 'nip' => '...', /* ... */]);

$next = $connect->onboarding->finalize('seller-42')->getNextAction();
if ($next !== null && $next->getUrl() !== null) {
    header('Location: ' . $next->getUrl());         // dalszy krok na stronie dpay
    exit;
}
```

Dane segmentów to tablice z nazwami pól API; sprawdza je API (`InvalidRequestException::getFieldErrors()`), a każda
aktualizacja zastępuje cały segment. Pozostałe metody: `updateBankAccount()`, `updateIdentity()`,
`updateRepresentation()`, `uploadDocument()` (`DocumentUpload`), `addBeneficiary()`, `removeBeneficiary()`, a także
`$connect->invitations` (zaproszenia reprezentantów i beneficjentów) i `$connect->activation` (opłata aktywacyjna
i sprawdzenie właściciela rachunku).

### Płatność w imieniu sprzedawcy

```php
use DPay\Connect\ConnectFee;
use DPay\Exception\PaymentRejectedException;

$request = RegisterPaymentRequest::create(Money::pln(10000), TransactionType::TRANSFERS, $urls)
    ->withDescription('Zamówienie #1234')
    ->withConnectFee(ConnectFee::create(Money::pln(500)));   // opcjonalnie: Twoja opłata za tę płatność

try {
    $payment = $connect->payments->register('seller-42', $request, 'order-1234-1');
    $payment->getRedirectUrl();
    $payment->isIdempotentReplay();                 // true - płatność z wcześniejszego żądania z tym kluczem
} catch (PaymentRejectedException $exception) {
    // odmowa jest zapisana pod tym kluczem - kolejna próba potrzebuje nowego, np. "order-1234-2"
}
```

Connect obsługuje PLN i `transactionType` `transfers`. Zlecenie wypłaty, preautoryzację i płatności cykliczne SDK
odrzuca przed wysłaniem.

### Klucze idempotencji

Klucz jest wymagany w `payments->register()`, `refunds->create()` i `payouts->create()`, a SDK nigdy nie tworzy go
sam i nie ponawia żądań. Zapisz go przed wysłaniem:

- błąd sieci (`TransportException`) lub 5xx (`ApiServerException`) - powtórz z tym samym kluczem i tymi samymi danymi;
- `PAYMENT_IN_PROGRESS` lub `PAYMENT_PENDING_RECONCILIATION` (`getErrorCode()`, HTTP 409) - wynik nie jest jeszcze
  znany, nie używaj nowego klucza;
- odmowa płatności, nieudany zwrot lub nieudana wypłata - nowa próba potrzebuje nowego klucza.

Wypłata bez obiektu wypłaty w odpowiedzi (`getPayout()` zwraca `null`) nie jest chroniona kluczem: powtórka po
zakończeniu pierwszej zleca kolejną wypłatę dostępnego salda.

### Zwroty, wypłaty i dane sprzedawcy

```php
use DPay\Connect\ConnectRefundRequest;

$refundRequest = ConnectRefundRequest::create($payment->getTransactionId(), Money::pln(2500))->withReason('Zwrot towaru');
$preview = $connect->refunds->preview('seller-42', $refundRequest);
if ($preview->canRequest()) {
    $refund = $connect->refunds->create('seller-42', $refundRequest, 'refund-77');
    $refund->isSucceeded();                         // isFailed(), isPending() - wtedy powtórz z tym samym kluczem
}

$payout = $connect->payouts->create('seller-42', 'payout-seller-42-2026-12-01');   // całe dostępne saldo
$payout->isFailed();

$connect->merchants->get('seller-42')->getBalance();
foreach ($connect->merchants->iterateTransactions('seller-42') as $transaction) {
    $transaction->getValue();                       // np. "100.00"; getRefundedAmountMinor() - grosze
}
$connect->merchants->accountFrame('seller-42')->getEmbedUrl();           // panel sprzedawcy do osadzenia w iframe
```

Nieudany zwrot i nieudana wypłata to wynik, nie wyjątek - sprawdź `isFailed()`. Zwroty płatności produkcyjnych API
odrzuca obecnie kodem `CONNECT_LIVE_REFUND_NOT_READY`.

### Webhooki partnera

`WebhookVerifier` działa tak samo jak dla sprzedawcy. Zdarzenia partnera (`WebhookEventType::PARTNER`) mają obiekty
`getMerchant()`, `getReverification()`, `getAuthorization()`, `getConnectSellerAgreement()`, `getInvitation()`
i `getPartnerPayout()`, a sprzedawcę wskazuje `getMerchantRef()`. Endpoint partnera i adres podany w płatności
(`withWebhook()`) mają różne sekrety `whsec_...` - weryfikuj każdy adres jego sekretem.

## Obsługa błędów

Wszystkie wyjątki SDK implementują `DPay\Exception\ExceptionInterface`.

```php
use DPay\Exception\ApiErrorException;
use DPay\Exception\InvalidRequestException;
use DPay\Exception\RateLimitException;
use DPay\Exception\TransportException;

try {
    $payment = $dpay->payments->register($request);
} catch (InvalidRequestException $exception) {
    $exception->getFieldErrors();
    $exception->getTransactionId();   // transakcja utworzona przed błędem, np. odrzucone pobranie z karty
    $exception->getCardError();       // CardError: getCode(), getDeclineCode() (ISO 8583), getDeclineMessage()
} catch (RateLimitException $exception) {
    $exception->getRetryAfter();      // sekundy; getReset() - czas Unix odnowienia limitu
} catch (ApiErrorException $exception) {
    $exception->getHttpStatus();
    $exception->getErrorCode();
} catch (TransportException $exception) {
    // błąd sieci - status płatności nieznany, użyj payments->details()
}
```

Odmowa karty z HTTP 200 (`success: false`) rzuca `CardPaymentException`: `getErrorCode()` to komunikat API
(np. `DCC_OFFER_EXPIRED`), a `getCardError()` - kod odmowy, gdy wystawca go podał.

## Konfiguracja

| Opcja | Typ | Opis |
|---|---|---|
| `service` | string | Nazwa Punktu Płatności z panel.dpay.pl (wymagane) |
| `secret_hash` | string | Klucz Secret Hash (wymagane) |
| `timeout` | int | Timeout HTTP w sekundach (domyślnie 30) |
| `http_client` | HttpClientInterface | Własny klient HTTP (testy, proxy) |
| `base_urls` | array | Nadpisanie hostów API, klucze: `api_payments`, `panel`, `gateway` |

`ConnectClient` przyjmuje `api_key` (wymagane, `dp_live_...` lub `dp_test_...`) zamiast `service` i `secret_hash`;
pozostałe opcje są takie same.

## Licencja

Apache-2.0
