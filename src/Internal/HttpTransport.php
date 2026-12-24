<?php

declare(strict_types=1);

namespace DPay\Internal;

use DPay\Connect\ApiKey;
use DPay\Exception\ApiErrorException;
use DPay\Exception\ApiServerException;
use DPay\Exception\TransportException;
use DPay\Http\ApiRequest;
use DPay\Http\ApiResponse;
use DPay\Http\HttpClientInterface;
use DPay\Version;
use InvalidArgumentException;
use stdClass;

/**
 * JSON over HTTP shared by the merchant client (ApiRequestor) and the Connect client (ConnectRequestor): SDK headers,
 * body encoding, response decoding and error mapping. It knows nothing about authorization.
 */
final class HttpTransport
{
    private BaseUrls $baseUrls;

    private HttpClientInterface $httpClient;

    private ErrorMapper $errorMapper;

    private ?ApiKey $apiKey;

    /**
     * @param ApiKey|null $apiKey sent as a bearer token. It is added here and not passed as a header by the caller, so that
     *                            it never becomes a function argument recorded in an exception trace
     */
    public function __construct(BaseUrls $baseUrls, HttpClientInterface $httpClient, ?ApiKey $apiKey = null)
    {
        $this->apiKey = $apiKey;
        $this->baseUrls = $baseUrls;
        $this->httpClient = $httpClient;
        $this->errorMapper = new ErrorMapper();
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $extraHeaders sent after the SDK headers; names and values must not contain
     *                                            line breaks
     */
    public function sendRaw(string $method, string $host, string $path, ?array $body, array $extraHeaders = []): ApiResponse
    {
        $url = $this->baseUrls->resolve($host) . $path;
        $headers = [
            'Accept' => 'application/json',
            'User-Agent' => 'dpay-php-sdk/' . Version::SDK . ' php/' . PHP_VERSION,
        ];
        foreach ($extraHeaders as $name => $value) {
            if (preg_match('/^[A-Za-z0-9-]+\z/', $name) !== 1 || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
                throw new InvalidArgumentException(sprintf('Invalid request header "%s"', $name));
            }
            $headers[$name] = $value;
        }
        if ($this->apiKey !== null) {
            $headers['Authorization'] = 'Bearer ' . $this->apiKey->reveal();
        }

        $encoded = null;
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
            $previousPrecision = ini_set('serialize_precision', '-1');
            $encoded = json_encode(
                $body === [] ? new stdClass() : $body,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
            if ($previousPrecision !== false) {
                ini_set('serialize_precision', $previousPrecision);
            }
            if ($encoded === false) {
                throw new TransportException('Unable to encode request body as JSON');
            }
        }

        return $this->httpClient->request(new ApiRequest($method, $url, $headers, $encoded));
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $headers
     */
    public function send(string $method, string $host, string $path, ?array $body, array $headers = []): ApiResponse
    {
        $response = $this->sendRaw($method, $host, $path, $body, $headers);
        if ($response->getStatus() >= 400) {
            throw $this->mapError($response);
        }

        return $response;
    }

    public function mapError(ApiResponse $response): ApiErrorException
    {
        return $this->errorMapper->map($response);
    }

    /**
     * @return array<mixed>
     */
    public function decodeOrFail(ApiResponse $response): array
    {
        $data = $response->decodeJson();
        if ($data === null) {
            throw self::unexpected('Invalid JSON in API response', $response);
        }

        return $data;
    }

    /** The API answered with a body the SDK cannot use. */
    public static function unexpected(string $message, ApiResponse $response): ApiServerException
    {
        return new ApiServerException($message, $response->getStatus(), null, [], $response->getBody());
    }
}
