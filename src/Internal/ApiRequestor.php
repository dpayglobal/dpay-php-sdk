<?php

declare(strict_types=1);

namespace DPay\Internal;

use DPay\Config;
use DPay\Exception\ApiErrorException;
use DPay\Http\ApiResponse;
use DPay\Http\HttpClientInterface;

final class ApiRequestor
{
    private Config $config;

    private HttpTransport $transport;

    private ChecksumCalculator $checksum;

    public function __construct(Config $config, HttpClientInterface $httpClient)
    {
        $this->config = $config;
        $this->transport = new HttpTransport($config->baseUrls(), $httpClient);
        $this->checksum = new ChecksumCalculator($config->secretHash());
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function checksum(): ChecksumCalculator
    {
        return $this->checksum;
    }

    /**
     * Your service name for a panel (`/api/v1/pbl/*`) request body, trimmed like the API trims it (ServerTrim).
     */
    public function panelService(): string
    {
        return ServerTrim::required($this->config->service(), 'service');
    }

    /**
     * A panel (`/api/v1/pbl/*`) body ready to send: every string trimmed the way the API trims it before it verifies
     * the checksum (ServerTrim), then signed with the ordered-body checksum over the values as sent.
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function signPanelBody(array $body): array
    {
        /** @var array<string, mixed> $trimmed */
        $trimmed = ServerTrim::trimStrings($body);
        $trimmed['checksum'] = $this->checksum->orderedBody($trimmed);

        return $trimmed;
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $headers extra request headers (e.g. `DigitalPayments-PSP-Message-ID`)
     * @return array<mixed>
     */
    public function postJson(string $host, string $path, array $body, array $headers = []): array
    {
        return $this->transport->decodeOrFail($this->send('POST', $host, $path, $body, $headers));
    }

    /**
     * @return array<mixed>
     */
    public function getJson(string $host, string $path): array
    {
        return $this->transport->decodeOrFail($this->send('GET', $host, $path, null));
    }

    public function getText(string $host, string $path): string
    {
        return $this->send('GET', $host, $path, null)->getBody();
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $headers
     */
    public function send(string $method, string $host, string $path, ?array $body, array $headers = []): ApiResponse
    {
        return $this->transport->send($method, $host, $path, $body, $headers);
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $extraHeaders sent after the SDK headers; names and values must not contain
     *                                            line breaks
     */
    public function sendRaw(string $method, string $host, string $path, ?array $body, array $extraHeaders = []): ApiResponse
    {
        return $this->transport->sendRaw($method, $host, $path, $body, $extraHeaders);
    }

    public function mapError(ApiResponse $response): ApiErrorException
    {
        return $this->transport->mapError($response);
    }
}
