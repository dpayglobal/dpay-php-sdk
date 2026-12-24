<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Http\CurlHttpClient;
use DPay\Internal\ConnectRequestor;
use DPay\Internal\HttpTransport;

/**
 * Client of dpay Connect: a platform (partner) onboards sellers and operates on their behalf with its own API key.
 * It is separate from DPayClient, because a partner has no service name and no Secret Hash.
 *
 * Every seller is addressed by the partner's own reference (`ref`: letters, digits, `.`, `_`, `-`). Keep references
 * unique across all your channels. The mode (sandbox or live) follows the partner account, not the key prefix.
 */
final class ConnectClient
{
    public ConsentService $consents;

    public OnboardingService $onboarding;

    public InvitationService $invitations;

    public ActivationService $activation;

    public MerchantService $merchants;

    public ConnectPaymentService $payments;

    public ConnectRefundService $refunds;

    public ConnectPayoutService $payouts;

    private ConnectConfig $config;

    /**
     * @param array<string, mixed> $options `api_key` (required), `timeout`, `http_client`, `base_urls`
     */
    public function __construct(
        #[\SensitiveParameter]
        array $options
    ) {
        $this->config = ConnectConfig::fromArray($options);
        $httpClient = $this->config->httpClient() ?? new CurlHttpClient($this->config->timeout());
        $api = new ConnectRequestor(new HttpTransport($this->config->baseUrls(), $httpClient, $this->config->apiKey()));

        $this->consents = new ConsentService($api);
        $this->onboarding = new OnboardingService($api);
        $this->invitations = new InvitationService($api);
        $this->activation = new ActivationService($api);
        $this->merchants = new MerchantService($api);
        $this->payments = new ConnectPaymentService($api);
        $this->refunds = new ConnectRefundService($api);
        $this->payouts = new ConnectPayoutService($api);
    }

    public function getConfig(): ConnectConfig
    {
        return $this->config;
    }
}
