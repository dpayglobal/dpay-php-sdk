<?php

declare(strict_types=1);

namespace DPay\Tests\Http;

use DPay\Http\ApiRequest;
use DPay\Http\CurlHttpClient;
use PHPUnit\Framework\TestCase;

/** Sends real requests to the PHP built-in server on the loopback interface. */
final class CurlHttpClientTest extends TestCase
{
    /** @var resource|null */
    private static $process = null;

    private static string $url = '';

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            self::markTestSkipped('No free local port');
        }
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        $process = proc_open(
            [PHP_BINARY, '-S', $address, __DIR__ . '/echo_server.php'],
            [['file', '/dev/null', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $pipes
        );
        if ($process === false) {
            self::markTestSkipped('The PHP built-in server cannot be started');
        }
        self::$process = $process;
        self::$url = 'http://' . $address;

        for ($attempt = 0; $attempt < 100; $attempt++) {
            $connection = @stream_socket_client('tcp://' . $address, $code, $message, 0.1);
            if ($connection !== false) {
                fclose($connection);

                return;
            }
            usleep(50000);
        }
        self::markTestSkipped('The PHP built-in server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$process !== null) {
            proc_terminate(self::$process);
            proc_close(self::$process);
            self::$process = null;
        }
    }

    /**
     * @dataProvider methods
     */
    public function testSendsMethodHeadersAndBody(string $method, ?string $body): void
    {
        $response = (new CurlHttpClient(5))->request(new ApiRequest(
            $method,
            self::$url . '/api/x?page=2',
            ['On-Behalf-Of' => 'seller-1', 'Content-Type' => 'application/json'],
            $body
        ));

        self::assertSame(200, $response->getStatus());
        self::assertSame('true', $response->getHeader('idempotent-replay'));
        self::assertSame(
            ['method' => $method, 'path' => '/api/x?page=2', 'on_behalf_of' => 'seller-1', 'body' => (string) $body],
            json_decode($response->getBody(), true)
        );
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function methods(): array
    {
        return [
            'GET' => ['GET', null],
            'POST' => ['POST', '{"a":1}'],
            'POST without a body' => ['POST', null],
            'PATCH' => ['PATCH', '{"a":1}'],
            'DELETE' => ['DELETE', null],
        ];
    }
}
