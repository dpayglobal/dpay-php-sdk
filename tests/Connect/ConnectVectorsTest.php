<?php

declare(strict_types=1);

namespace DPay\Tests\Connect;

use DPay\Connect\ConnectClient;
use DPay\Connect\SettlementDetails;
use DPay\Exception\ApiErrorException;
use DPay\Exception\ApiServerException;
use DPay\Exception\AuthenticationException;
use DPay\Exception\InvalidRequestException;
use DPay\Exception\NotFoundException;
use DPay\Exception\PaymentRejectedException;
use DPay\Exception\PermissionException;
use DPay\Exception\RateLimitException;
use DPay\Exception\SignatureVerificationException;
use DPay\Http\ApiRequest;
use DPay\Http\ApiResponse;
use DPay\Money;
use DPay\Tests\Support\ConnectCall;
use DPay\Tests\Support\ConnectModels;
use DPay\Tests\Support\Json;
use DPay\Tests\Support\MockHttpClient;
use DPay\Webhook\WebhookEvent;
use DPay\Webhook\WebhookEventType;
use DPay\Webhook\WebhookVerifier;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use Throwable;

/**
 * Runs tests/Fixtures/connect_vectors.json, the cases shared by all dpay SDKs (format: `_format` in the file).
 */
final class ConnectVectorsTest extends TestCase
{
    private const ERRORS = [
        'value_error' => InvalidArgumentException::class,
        'api_error' => ApiErrorException::class,
        'authentication_error' => AuthenticationException::class,
        'access_denied_error' => PermissionException::class,
        'not_found_error' => NotFoundException::class,
        'invalid_request_error' => InvalidRequestException::class,
        'rate_limit_error' => RateLimitException::class,
        'api_server_error' => ApiServerException::class,
        'payment_rejected_error' => PaymentRejectedException::class,
        'signature_verification_error' => SignatureVerificationException::class,
    ];

    private const DERIVED = [
        'is_final' => 'isFinal',
        'is_succeeded' => 'isSucceeded',
        'is_failed' => 'isFailed',
        'is_pending' => 'isPending',
        'is_idempotent_replay' => 'isIdempotentReplay',
        'is_paid' => 'isPaid',
        'is_inline_processing' => 'isInlineProcessing',
        'is_simulated' => 'isSimulated',
        'is_complete' => 'isComplete',
        'has_more' => 'hasMore',
        'redirect_url' => 'getRedirectUrl',
    ];

    private const EVENT_OBJECTS = [
        'refund' => ['getRefund', [
            'id' => 'getId',
            'payment' => 'getPayment',
            'status' => 'getStatus',
            'amount' => 'getAmount',
            'currency' => 'getCurrency',
            'created' => 'getCreated',
            'succeeded_at' => 'getSucceededAt',
            'failure' => 'getFailure',
        ]],
        'merchant' => ['getMerchant', ['id' => 'getId', 'status' => 'getStatus', 'channel' => 'getChannel']],
        'reverification' => ['getReverification', ['id' => 'getId', 'status' => 'getStatus']],
        'authorization' => ['getAuthorization', ['status' => 'getStatus', 'revoked_at' => 'getRevokedAt']],
        'connect_seller_agreement' => ['getConnectSellerAgreement', [
            'id' => 'getId',
            'status' => 'getStatus',
            'channel' => 'getChannel',
            'accepted_at' => 'getAcceptedAt',
        ]],
        'invitation' => ['getInvitation', ['id' => 'getId', 'role' => 'getRole', 'status' => 'getStatus']],
        'partner_payout' => ['getPartnerPayout', [
            'id' => 'getId',
            'amount' => 'getAmount',
            'currency' => 'getCurrency',
            'status' => 'getStatus',
            'paid_at' => 'getPaidAt',
        ]],
    ];

    /** @var array<string, mixed>|null */
    private static ?array $vectors = null;

    /** @var array<string, string>|null */
    private static ?array $bodies = null;

    /**
     * @dataProvider cases
     *
     * @param array<string, mixed> $case
     */
    public function testCase(array $case): void
    {
        $http = new MockHttpClient();
        $exchanges = Json::maps($case['exchanges']);
        foreach ($exchanges as $exchange) {
            $response = Json::map($exchange['response']);
            $body = $response['raw_body'] ?? json_encode($response['body'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $http->queue(new ApiResponse(Json::int($response['status']), Json::stringMap($response['headers']), Json::string($body)));
        }
        $key = Json::string(self::vectors()['api_key']);
        $client = new ConnectClient(['api_key' => $key, 'http_client' => $http]);
        $call = Json::map($case['call']);
        $expect = Json::map($case['expect']);

        $result = null;
        $error = null;
        try {
            $result = ConnectCall::run($client, Json::string($call['service']), Json::string($call['method']), Json::map($call['args']));
        } catch (Throwable $exception) {
            $error = $exception;
        }

        if (isset($expect['error'])) {
            self::assertNotNull($error, 'Expected an exception');
            self::assertError(Json::map($expect['error']), $error);
            self::assertStringNotContainsString($key, (string) $error);
        } else {
            if ($error !== null) {
                throw $error;
            }
            self::assertResult($expect, $result);
        }

        $requests = $http->requests();
        self::assertCount(count($exchanges), $requests);
        foreach ($exchanges as $index => $exchange) {
            // Raw JSON of the case, because decoding to arrays loses the difference between {} and []
            self::assertRequest(Json::map($exchange['request']), $requests[$index], $key, self::rawBody(Json::string($case['name']), $index));
        }
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function cases(): array
    {
        $cases = [];
        foreach (Json::maps(self::vectors()['cases']) as $case) {
            $cases[Json::string($case['name'])] = [$case];
        }

        return $cases;
    }

    public function testEveryMethodHasACase(): void
    {
        $covered = [];
        foreach (Json::maps(self::vectors()['cases']) as $case) {
            $call = Json::map($case['call']);
            $covered[Json::string($call['service']) . '.' . Json::string($call['method'])] = true;
        }
        $client = new ConnectClient(['api_key' => self::vectors()['api_key'], 'http_client' => new MockHttpClient()]);
        $methods = [];
        foreach (get_object_vars($client) as $name => $service) {
            self::assertIsObject($service);
            foreach ((new ReflectionClass($service))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if (!$method->isConstructor()) {
                    $methods[$name . '.' . $method->getName()] = true;
                }
            }
        }
        ksort($covered);
        ksort($methods);

        self::assertSame(array_keys($methods), array_keys($covered));
    }

    /** A getter missing in the map would never be compared with the vectors. */
    public function testEveryGetterIsMapped(): void
    {
        $derived = array_merge(array_values(self::DERIVED), ['getRaw', 'fromArray', '__construct', 'iterate']);
        foreach (glob(__DIR__ . '/../../src/Connect/*.php') ?: [] as $file) {
            $class = 'DPay\\Connect\\' . basename($file, '.php');
            self::assertTrue(class_exists($class), $class);
            $reflection = new ReflectionClass($class);
            if (!$reflection->hasMethod('getRaw')) {
                continue;
            }
            self::assertArrayHasKey($class, ConnectModels::GETTERS);
            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if (!in_array($method->getName(), $derived, true)) {
                    self::assertContains($method->getName(), ConnectModels::GETTERS[$class], $class);
                }
            }
        }
    }

    public function testApiKeys(): void
    {
        $keys = Json::map(self::vectors()['api_keys']);
        foreach (Json::strings($keys['valid']) as $key) {
            self::assertInstanceOf(ConnectClient::class, new ConnectClient(['api_key' => $key]));
        }
        foreach (Json::strings($keys['invalid']) as $key) {
            try {
                new ConnectClient(['api_key' => $key]);
                self::fail(sprintf('Key "%s" was accepted', $key));
            } catch (InvalidArgumentException $exception) {
                if ($key !== '') {
                    self::assertStringNotContainsString($key, $exception->getMessage());
                }
            }
        }
    }

    /**
     * @dataProvider deliveries
     *
     * @param array<string, mixed> $delivery
     */
    public function testWebhook(array $delivery): void
    {
        $now = Json::int(Json::map(self::vectors()['webhooks'])['now']);
        $construct = static fn (): WebhookEvent => WebhookVerifier::constructEvent(
            Json::string($delivery['raw_body']),
            Json::stringMap($delivery['headers']),
            Json::strings($delivery['secrets']),
            300,
            $now
        );
        $expect = Json::map($delivery['expect']);
        if (isset($expect['error'])) {
            $this->expectException(self::ERRORS[Json::string(Json::map($expect['error'])['class'])]);
            $construct();

            return;
        }

        $event = $construct();
        self::assertSame($expect['id'], $event->getId());
        self::assertSame($expect['type'], $event->getType());
        self::assertSame($expect['livemode'], $event->isLivemode());
        self::assertSame($expect['service'], $event->getService());
        self::assertSame($expect['merchant_ref'], $event->getMerchantRef());
        self::assertSame($expect['object_type'], $event->getObjectType());

        foreach (self::EVENT_OBJECTS as $type => [$getter, $fields]) {
            $object = ConnectModels::call($event, $getter);
            if ($type !== $expect['object_type']) {
                self::assertNull($object, $getter);
                continue;
            }
            self::assertIsObject($object);
            $actual = [];
            foreach ($fields as $field => $method) {
                $value = ConnectModels::call($object, $method);
                $actual[$field] = $value instanceof Money ? $value->getMinor() : $value;
            }
            self::assertSubset($expect['object'], $actual, 'object');
            self::assertSame($event->getObject(), ConnectModels::call($object, 'getRaw'));
        }
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function deliveries(): array
    {
        $deliveries = [];
        foreach (Json::maps(Json::map(self::vectors()['webhooks'])['deliveries']) as $delivery) {
            $deliveries[Json::string($delivery['name'])] = [$delivery];
        }

        return $deliveries;
    }

    public function testEventTypes(): void
    {
        $types = Json::map(Json::map(self::vectors()['webhooks'])['event_types']);

        self::assertSame($types['partner'], WebhookEventType::PARTNER);
        self::assertSame($types['merchant'], WebhookEventType::MERCHANT);
    }

    /**
     * @param array<string, mixed> $expect
     * @param mixed $result
     */
    private static function assertResult(array $expect, $result): void
    {
        $actual = ConnectModels::toApi($result);
        $expected = $expect['result'];
        if (is_array($result) && is_array($expected) && array_key_exists('data', $expected)) {
            $actual = ['data' => $actual];
        } elseif (is_array($result) && is_array($expected) && array_key_exists('invitations', $expected)) {
            $actual = ['invitations' => $actual];
        }
        self::assertSubset($expected, $actual, 'result');

        foreach (Json::map($expect['derived'] ?? []) as $name => $value) {
            self::assertIsObject($result);
            $model = $result instanceof SettlementDetails ? $result->getMeta() : $result;
            self::assertSame($value, ConnectModels::call($model, self::DERIVED[$name]), $name);
        }
    }

    /**
     * @param array<string, mixed> $expected
     */
    private static function assertError(array $expected, Throwable $error): void
    {
        $class = self::ERRORS[Json::string($expected['class'])];
        if ($class === InvalidArgumentException::class) {
            self::assertInstanceOf($class, $error);

            return;
        }
        self::assertSame($class, get_class($error), $error->getMessage());
        self::assertInstanceOf(ApiErrorException::class, $error);
        $actual = [
            'class' => $expected['class'],
            'status' => $error->getHttpStatus(),
            'code' => $error->getErrorCode(),
            'message' => $error->getMessage(),
            'fields' => $error->getFieldErrors(),
            'transaction_id' => $error->getTransactionId(),
            'retry_after' => $error instanceof RateLimitException ? $error->getRetryAfter() : null,
            'is_idempotent_replay' => $error instanceof PaymentRejectedException && $error->isIdempotentReplay(),
        ];
        foreach ($expected as $key => $value) {
            self::assertArrayHasKey($key, $actual);
            self::assertSame($value, $actual[$key], $key);
        }
    }

    /**
     * @param array<string, mixed> $expected
     */
    private static function assertRequest(array $expected, ApiRequest $request, string $apiKey, string $expectedBody): void
    {
        self::assertSame($expected['method'], $request->getMethod());
        $url = Json::map(parse_url($request->getUrl()));
        self::assertSame('https', $url['scheme']);
        self::assertSame($expected['host'], $url['host']);
        self::assertSame($expected['path'], $url['path']);
        parse_str(Json::string($url['query'] ?? ''), $query);
        self::assertSame($expected['query'], $query);
        self::assertStringEndsNotWith('?', $request->getUrl());

        $headers = $request->getHeaders();
        self::assertSame('Bearer ' . $apiKey, $headers['Authorization']);
        self::assertSame('application/json', $headers['Accept']);
        $connect = Json::map($expected['headers']);
        foreach (['On-Behalf-Of', 'Idempotency-Key'] as $name) {
            self::assertSame($connect[$name] ?? null, $headers[$name] ?? null, $name);
        }

        if ($expectedBody === 'null') {
            self::assertNull($request->getBody());
            self::assertArrayNotHasKey('Content-Type', $headers);
        } else {
            self::assertSame($expectedBody, Json::canonical((string) $request->getBody()));
            self::assertSame('application/json', $headers['Content-Type']);
        }
    }

    /** Canonical JSON of the expected request body. */
    private static function rawBody(string $case, int $exchange): string
    {
        if (self::$bodies === null) {
            self::$bodies = [];
            /** @var object{cases: array<int, object{name: string, exchanges: array<int, object{request: object{body: mixed}}>}>} $vectors */
            $vectors = json_decode((string) file_get_contents(self::path()));
            foreach ($vectors->cases as $item) {
                foreach ($item->exchanges as $index => $value) {
                    self::$bodies[$item->name . '#' . $index] = Json::canonical((string) json_encode($value->request->body));
                }
            }
        }

        return self::$bodies[$case . '#' . $exchange];
    }

    /**
     * Compares only the expected keys of objects; lists as a whole. Numbers compare by value, everything else strictly.
     *
     * @param mixed $expected
     * @param mixed $actual
     */
    private static function assertSubset($expected, $actual, string $path): void
    {
        if (is_array($expected)) {
            self::assertIsArray($actual, $path);
            if ($expected === [] || array_keys($expected) === range(0, count($expected) - 1)) {
                self::assertCount(count($expected), $actual, $path);
            }
            foreach ($expected as $key => $value) {
                self::assertArrayHasKey($key, $actual, $path);
                self::assertSubset($value, $actual[$key], $path . '.' . $key);
            }
        } elseif (is_float($expected) || is_float($actual)) {
            self::assertTrue(is_int($actual) || is_float($actual), $path);
            self::assertEqualsWithDelta($expected, $actual, 0.000001, $path);
        } else {
            self::assertSame($expected, $actual, $path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function vectors(): array
    {
        return self::$vectors ??= Json::file(self::path());
    }

    private static function path(): string
    {
        return __DIR__ . '/../Fixtures/connect_vectors.json';
    }
}
