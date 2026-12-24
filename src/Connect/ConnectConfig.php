<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Http\HttpClientInterface;
use DPay\Internal\BaseUrls;
use DPay\Internal\ClientOptions;

final class ConnectConfig
{
    private const KNOWN_OPTIONS = ['api_key', 'timeout', 'http_client', 'base_urls'];

    private ApiKey $apiKey;

    private int $timeout;

    private ?HttpClientInterface $httpClient;

    private BaseUrls $baseUrls;

    private function __construct(ApiKey $apiKey, int $timeout, ?HttpClientInterface $httpClient, BaseUrls $baseUrls)
    {
        $this->apiKey = $apiKey;
        $this->timeout = $timeout;
        $this->httpClient = $httpClient;
        $this->baseUrls = $baseUrls;
    }

    /**
     * @param array<string, mixed> $options
     */
    public static function fromArray(
        #[\SensitiveParameter]
        array $options
    ): self {
        ClientOptions::assertKnown($options, self::KNOWN_OPTIONS);

        return new self(
            new ApiKey($options['api_key'] ?? null),
            ClientOptions::timeout($options),
            ClientOptions::httpClient($options),
            ClientOptions::baseUrls($options)
        );
    }

    /**
     * @internal
     */
    public function apiKey(): ApiKey
    {
        return $this->apiKey;
    }

    public function timeout(): int
    {
        return $this->timeout;
    }

    public function httpClient(): ?HttpClientInterface
    {
        return $this->httpClient;
    }

    public function baseUrls(): BaseUrls
    {
        return $this->baseUrls;
    }
}
