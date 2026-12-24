<?php

declare(strict_types=1);

namespace DPay\Internal;

use DPay\Connect\ApiKey;
use DPay\Exception\ApiErrorException;
use DPay\Http\ApiResponse;

/**
 * Requests of the Connect client: the partner key in `Authorization`, no service and no checksum, strings sent as given.
 */
final class ConnectRequestor
{
    private const PARTNER_API = '/api/partner/v1';

    private ApiKey $apiKey;

    private HttpTransport $transport;

    public function __construct(ApiKey $apiKey, HttpTransport $transport)
    {
        $this->apiKey = $apiKey;
        $this->transport = $transport;
    }

    /**
     * @param array<string, string|int|null> $query null values are left out
     * @return array<mixed>
     */
    public function get(string $path, array $query = []): array
    {
        $encoded = http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        return $this->partner('GET', $path . ($encoded === '' ? '' : '?' . $encoded), null);
    }

    /**
     * @param array<string, mixed> $body empty = `{}`
     * @return array<mixed>
     */
    public function post(string $path, array $body = []): array
    {
        return $this->partner('POST', $path, $body);
    }

    /**
     * @param array<string, mixed> $body
     * @return array<mixed>
     */
    public function patch(string $path, array $body): array
    {
        return $this->partner('PATCH', $path, $body);
    }

    /**
     * @return array<mixed>
     */
    public function delete(string $path): array
    {
        return $this->partner('DELETE', $path, null);
    }

    /**
     * Partner API request whose error statuses the caller interprets.
     *
     * @param array<string, mixed>|null $body
     * @param array<string, string> $headers
     */
    public function partnerRaw(string $method, string $path, ?array $body, array $headers = []): ApiResponse
    {
        return $this->sendRaw($method, BaseUrls::PANEL, self::PARTNER_API . $path, $body, $headers);
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $headers
     */
    public function sendRaw(string $method, string $host, string $path, ?array $body, array $headers = []): ApiResponse
    {
        return $this->transport->sendRaw($method, $host, $path, $body, ['Authorization' => 'Bearer ' . $this->apiKey->reveal()] + $headers);
    }

    public function mapError(ApiResponse $response): ApiErrorException
    {
        return $this->transport->mapError($response);
    }

    /**
     * @return array<mixed>
     */
    public function decodeOrFail(ApiResponse $response): array
    {
        return $this->transport->decodeOrFail($response);
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array<mixed>
     */
    private function partner(string $method, string $path, ?array $body): array
    {
        $response = $this->partnerRaw($method, $path, $body);
        if ($response->getStatus() >= 400) {
            throw $this->mapError($response);
        }

        return $this->decodeOrFail($response);
    }
}
