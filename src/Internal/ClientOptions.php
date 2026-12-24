<?php

declare(strict_types=1);

namespace DPay\Internal;

use DPay\Http\HttpClientInterface;
use InvalidArgumentException;

/** Client options common to DPayClient and ConnectClient: `timeout`, `http_client`, `base_urls`. */
final class ClientOptions
{
    private const DEFAULT_TIMEOUT = 30;

    /**
     * @param array<string, mixed> $options
     * @param array<int, string> $known
     */
    public static function assertKnown(
        #[\SensitiveParameter]
        array $options,
        array $known
    ): void {
        foreach (array_keys($options) as $key) {
            if (!in_array($key, $known, true)) {
                throw new InvalidArgumentException(sprintf('Unknown option "%s"', $key));
            }
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    public static function timeout(
        #[\SensitiveParameter]
        array $options
    ): int {
        $timeout = $options['timeout'] ?? self::DEFAULT_TIMEOUT;
        if (!is_int($timeout) || $timeout < 1) {
            throw new InvalidArgumentException('Option "timeout" must be a positive integer');
        }

        return $timeout;
    }

    /**
     * @param array<string, mixed> $options
     */
    public static function httpClient(
        #[\SensitiveParameter]
        array $options
    ): ?HttpClientInterface {
        $httpClient = $options['http_client'] ?? null;
        if ($httpClient !== null && !$httpClient instanceof HttpClientInterface) {
            throw new InvalidArgumentException('Option "http_client" must implement HttpClientInterface');
        }

        return $httpClient;
    }

    /**
     * @param array<string, mixed> $options
     */
    public static function baseUrls(
        #[\SensitiveParameter]
        array $options
    ): BaseUrls {
        $overrides = $options['base_urls'] ?? [];
        if (!is_array($overrides)) {
            throw new InvalidArgumentException('Option "base_urls" must be an array');
        }
        $normalized = [];
        foreach ($overrides as $host => $url) {
            if (!is_string($url) || $url === '') {
                throw new InvalidArgumentException('Base URLs must be non-empty strings');
            }
            $normalized[(string) $host] = $url;
        }

        return new BaseUrls($normalized);
    }

    private function __construct()
    {
    }
}
