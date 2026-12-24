<?php

declare(strict_types=1);

namespace DPay;

use DPay\Http\HttpClientInterface;
use DPay\Internal\BaseUrls;
use DPay\Internal\ClientOptions;
use InvalidArgumentException;

final class Config
{
    private const KNOWN_OPTIONS = ['service', 'secret_hash', 'timeout', 'http_client', 'base_urls'];

    private string $service;

    private string $secretHash;

    private int $timeout;

    private ?HttpClientInterface $httpClient;

    private BaseUrls $baseUrls;

    private function __construct(
        string $service,
        string $secretHash,
        int $timeout,
        ?HttpClientInterface $httpClient,
        BaseUrls $baseUrls
    ) {
        $this->service = $service;
        $this->secretHash = $secretHash;
        $this->timeout = $timeout;
        $this->httpClient = $httpClient;
        $this->baseUrls = $baseUrls;
    }

    /**
     * @param array<string, mixed> $options
     */
    public static function fromArray(array $options): self
    {
        ClientOptions::assertKnown($options, self::KNOWN_OPTIONS);

        $service = $options['service'] ?? null;
        if (!is_string($service) || $service === '') {
            throw new InvalidArgumentException('Option "service" is required and must be a non-empty string');
        }

        $secretHash = $options['secret_hash'] ?? null;
        if (!is_string($secretHash) || $secretHash === '') {
            throw new InvalidArgumentException('Option "secret_hash" is required and must be a non-empty string');
        }

        return new self(
            $service,
            $secretHash,
            ClientOptions::timeout($options),
            ClientOptions::httpClient($options),
            ClientOptions::baseUrls($options)
        );
    }

    public function service(): string
    {
        return $this->service;
    }

    public function secretHash(): string
    {
        return $this->secretHash;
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
