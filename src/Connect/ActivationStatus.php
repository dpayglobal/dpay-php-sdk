<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Money;
use DPay\Webhook\ObjectFields;

/** Result of activation->status(). */
final class ActivationStatus
{
    /** @var array<mixed> */
    private array $raw;

    /**
     * @param array<mixed> $raw
     */
    private function __construct(array $raw)
    {
        $this->raw = $raw;
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /** `initiated`, `pending`, `done`; null when there is no current attempt (also after a rejected or cancelled one). */
    public function getStatus(): ?string
    {
        return ObjectFields::string($this->data(), 'status');
    }

    public function isPaid(): bool
    {
        return ObjectFields::bool($this->data(), 'paid');
    }

    /** Price after the discount. */
    public function getAmount(): Money
    {
        return ObjectFields::decimal($this->data(), 'amount');
    }

    /** Price without the discount. */
    public function getBaseAmount(): Money
    {
        return ObjectFields::decimal($this->data(), 'base_amount');
    }

    public function getPromoCode(): ?string
    {
        return ObjectFields::string($this->data(), 'promo_code');
    }

    public function isPromoApplied(): bool
    {
        return ObjectFields::bool($this->data(), 'promo_applied');
    }

    public function getCurrency(): string
    {
        return ObjectFields::currency($this->data());
    }

    /** Whether the payment came from the declared account; null when not known. */
    public function getSenderAccountMatch(): ?bool
    {
        return ObjectFields::boolOrNull($this->data(), 'sender_account_match');
    }

    /** `pending`, `match`, `manual`, `reject`, `failed`, or null; the list is open. */
    public function getOwnerResult(): ?string
    {
        return ObjectFields::string($this->data(), 'owner_result');
    }

    public function isOwnerConfirmed(): bool
    {
        return ObjectFields::bool($this->data(), 'owner_confirmed');
    }

    public function isActivated(): bool
    {
        return ObjectFields::bool($this->data(), 'activated');
    }

    public function getBankId(): ?string
    {
        return ObjectFields::string($this->data(), 'bank_id');
    }

    /** `retail` or `company`. */
    public function getSuggestedVariant(): ?string
    {
        return ObjectFields::string($this->data(), 'suggested_variant');
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }

    /**
     * @return array<mixed>
     */
    private function data(): array
    {
        return ObjectFields::arrayOrNull($this->raw, 'data') ?? [];
    }
}
