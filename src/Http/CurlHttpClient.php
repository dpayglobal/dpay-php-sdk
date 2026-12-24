<?php

declare(strict_types=1);

namespace DPay\Http;

use DPay\Exception\TransportException;

final class CurlHttpClient implements HttpClientInterface
{
    private int $timeout;

    public function __construct(int $timeout = 30)
    {
        $this->timeout = $timeout;
    }

    public function request(ApiRequest $request): ApiResponse
    {
        $handle = curl_init($request->getUrl());
        if ($handle === false) {
            throw new TransportException('Unable to initialize cURL');
        }

        $method = $request->getMethod();
        if ($method === '') {
            throw new TransportException('HTTP method must not be empty');
        }

        $responseHeaders = [];
        $headerLines = [];
        foreach ($request->getHeaders() as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_HEADERFUNCTION => static function ($resource, string $line) use (&$responseHeaders): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $responseHeaders[trim($parts[0])] = trim($parts[1]);
                }

                return strlen($line);
            },
        ]);

        if ($request->getBody() !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $request->getBody());
        }

        $body = curl_exec($handle);
        if ($body === false) {
            $message = sprintf('cURL error %d: %s', curl_errno($handle), curl_error($handle));
            self::close($handle);

            throw new TransportException($message);
        }

        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        self::close($handle);

        return new ApiResponse($status, $responseHeaders, (string) $body);
    }

    /**
     * Needed only in PHP 7.4: since 8.0 the handle is an object freed on its own, and 8.5 deprecates curl_close().
     *
     * @param resource $handle CurlHandle since PHP 8.0
     */
    private static function close($handle): void
    {
        if (PHP_VERSION_ID < 80000) {
            curl_close($handle);
        }
    }
}
