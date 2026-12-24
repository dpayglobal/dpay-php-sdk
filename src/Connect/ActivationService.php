<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Internal\ConnectInput;
use DPay\Internal\ConnectRequestor;
use DPay\Webhook\ObjectFields;

/**
 * Activation payment of a new seller and the check of the account owner. When the API answers 503 (ApiServerException), send
 * the seller to getNextAction()->getUrl() of the onboarding instead.
 *
 * @phpstan-type ActivationData array{
 *  bank_id?: string, account_variant?: string|null, promo_code?: string|null
 * }
 * @phpstan-type OwnerVerificationData array{
 *  bank_id?: string|null, account_variant?: string|null
 * }
 */
final class ActivationService
{
    public const PURPOSE_ACTIVATION_PAYMENT = 'activation_payment';
    public const PURPOSE_ACCOUNT_OWNERSHIP = 'account_ownership';

    public const VARIANT_RETAIL = 'retail';
    public const VARIANT_COMPANY = 'company';

    private ConnectRequestor $api;

    public function __construct(ConnectRequestor $api)
    {
        $this->api = $api;
    }

    /**
     * Banks for the activation payment, or for verifyOwner() with PURPOSE_ACCOUNT_OWNERSHIP.
     *
     * @return array<int, ActivationBank>
     */
    public function banks(string $ref, ?string $purpose = null): array
    {
        return array_map(
            [ActivationBank::class, 'fromArray'],
            ObjectFields::objects($this->api->get($this->path($ref) . '/banks', ['purpose' => $purpose]), 'data')
        );
    }

    /**
     * Starts the activation payment. A repeated call resumes the open attempt (and then ignores another bank or promo
     * code), so it does not charge twice.
     *
     * @param array<string, mixed> $data
     * @phpstan-param ActivationData $data
     */
    public function start(string $ref, array $data): ActivationPayment
    {
        return ActivationPayment::fromArray($this->api->post($this->path($ref), $data));
    }

    /**
     * @param string|null $promo promo code to preview the price with; an unknown code is ignored
     */
    public function status(string $ref, ?string $promo = null): ActivationStatus
    {
        return ActivationStatus::fromArray($this->api->get($this->path($ref), ['promo' => $promo]));
    }

    /**
     * Starts a check of the account owner at the bank. Every call opens a new session.
     *
     * @param array<string, mixed> $data without it the bank and the variant of the activation payment are used
     * @phpstan-param OwnerVerificationData $data
     */
    public function verifyOwner(string $ref, array $data = []): OwnerVerification
    {
        return OwnerVerification::fromArray($this->api->post($this->path($ref) . '/verify-owner', $data));
    }

    private function path(string $ref): string
    {
        return '/onboarding/' . ConnectInput::ref($ref) . '/activation';
    }
}
