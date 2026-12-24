<?php

declare(strict_types=1);

namespace DPay\Tests\Connect;

use DPay\Connect\ConnectClient;
use DPay\Connect\ConnectConfig;
use DPay\Exception\AuthenticationException;
use DPay\Exception\TransportException;
use DPay\Http\ApiRequest;
use DPay\Http\ApiResponse;
use DPay\Http\HttpClientInterface;
use DPay\Tests\Support\MockHttpClient;
use Exception;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ConnectClientTest extends TestCase
{
    private const KEY = 'dp_test_ExampleKeyExampleKeyExampleKey000001';

    public function testMinimalConfig(): void
    {
        $config = (new ConnectClient(['api_key' => self::KEY]))->getConfig();

        self::assertSame(30, $config->timeout());
        self::assertNull($config->httpClient());
        self::assertSame('https://panel.dpay.pl', $config->baseUrls()->resolve('panel'));
        self::assertSame('https://api-payments.dpay.pl', $config->baseUrls()->resolve('api_payments'));
    }

    public function testFullConfig(): void
    {
        $http = new MockHttpClient();
        $config = ConnectConfig::fromArray([
            'api_key' => self::KEY,
            'timeout' => 5,
            'http_client' => $http,
            'base_urls' => ['panel' => 'https://mock.local/'],
        ]);

        self::assertSame(5, $config->timeout());
        self::assertSame($http, $config->httpClient());
        self::assertSame('https://mock.local', $config->baseUrls()->resolve('panel'));
    }

    /**
     * @dataProvider invalidOptions
     *
     * @param array<string, mixed> $options
     */
    public function testInvalidOptionsThrow(array $options, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        new ConnectClient($options);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidOptions(): array
    {
        return [
            'no key' => [[], '"api_key" is required'],
            'key of another type' => [['api_key' => 123], '"api_key" is required'],
            'merchant options' => [['api_key' => self::KEY, 'service' => 'MyShop'], 'service'],
            'timeout' => [['api_key' => self::KEY, 'timeout' => 0], 'timeout'],
            'base url' => [['api_key' => self::KEY, 'base_urls' => ['sandbox' => 'https://x.example']], 'sandbox'],
        ];
    }

    public function testInvalidKeyIsNotInTheMessage(): void
    {
        try {
            new ConnectClient(['api_key' => self::KEY . 'x']);
            self::fail('Expected an exception');
        } catch (InvalidArgumentException $exception) {
            self::assertStringNotContainsString('ExampleKey', $exception->getMessage());
            self::assertStringNotContainsString('dp_test_E', (string) $exception);
        }
    }

    public function testKeyIsNotVisibleInDumpsOfTheClient(): void
    {
        $http = new MockHttpClient();
        $http->queue(new ApiResponse(200, [], '{"data":[],"next_cursor":null}'));
        $client = new ConnectClient(['api_key' => self::KEY, 'http_client' => $http]);
        $client->merchants->list();

        ob_start();
        var_dump($client, $http->lastRequest());
        $dump = (string) ob_get_clean();

        self::assertStringNotContainsString('ExampleKey', $dump);
        self::assertStringNotContainsString('ExampleKey', print_r($client, true) . print_r($http->lastRequest(), true));
        self::assertStringNotContainsString('ExampleKey', var_export(new ConnectClient(['api_key' => self::KEY]), true));
        self::assertStringNotContainsString('ExampleKey', (string) json_encode($client));
    }

    public function testClientCannotBeSerialized(): void
    {
        $this->expectException(Exception::class);
        serialize(new ConnectClient(['api_key' => self::KEY]));
    }

    public function testKeyIsNotVisibleInApiErrors(): void
    {
        $http = new MockHttpClient();
        $http->queue(new ApiResponse(401, [], '{"message":"Unauthenticated."}'));
        $client = new ConnectClient(['api_key' => self::KEY, 'http_client' => $http]);

        try {
            $client->merchants->get('seller-1');
            self::fail('Expected an exception');
        } catch (AuthenticationException $exception) {
            self::assertStringNotContainsString('ExampleKey', (string) $exception);
        }
    }

    /** Error trackers record the arguments of every frame of a trace. */
    public function testKeyIsNotInTheTraceOfANetworkError(): void
    {
        $client = new ConnectClient(['api_key' => self::KEY, 'http_client' => new class () implements HttpClientInterface {
            public function request(ApiRequest $request): ApiResponse
            {
                throw new TransportException('cURL error 28');
            }
        }]);
        $previous = ini_set('zend.exception_ignore_args', '0');

        try {
            $client->merchants->get('seller-1');
            self::fail('Expected an exception');
        } catch (TransportException $exception) {
            $checked = 0;
            foreach ($exception->getTrace() as $frame) {
                if (strpos($frame['class'] ?? '', 'DPay\\Tests\\') === 0 && $frame['function'] !== 'request') {
                    break; // PHPUnit frames below
                }
                self::assertStringNotContainsString('ExampleKey', print_r($frame['args'] ?? [], true), $frame['function']);
                $checked++;
            }
            self::assertGreaterThan(3, $checked);
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /** iterate() must not fetch the next page before the caller needs it. */
    public function testIterateFetchesPagesLazily(): void
    {
        $http = new MockHttpClient();
        $http->queue(new ApiResponse(200, [], '{"data":[{"ref":"a"},{"ref":"b"}],"next_cursor":"c1"}'));
        $http->queue(new ApiResponse(200, [], '{"data":[{"ref":"c"}],"next_cursor":null}'));
        $client = new ConnectClient(['api_key' => self::KEY, 'http_client' => $http]);

        $refs = [];
        foreach ($client->merchants->iterate() as $merchant) {
            self::assertCount(count($refs) < 2 ? 1 : 2, $http->requests());
            $refs[] = $merchant->getRef();
        }

        self::assertSame(['a', 'b', 'c'], $refs);
    }
}
