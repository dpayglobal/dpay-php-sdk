<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Money;
use DPay\Webhook\ObjectFields;

/** Result of activation->start(). */
final class ActivationPayment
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

    /** Address of the bank to open for the seller; null in the sandbox. */
    public function getRedirectUrl(): ?string
    {
        return ObjectFields::string($this->data(), 'redirect_url');
    }

    /** `initiated`, `pending`, in the sandbox `simulated`; the list is open. */
    public function getStatus(): string
    {
        return ObjectFields::string($this->data(), 'status') ?? '';
    }

    public function getAmount(): Money
    {
        return ObjectFields::decimal($this->data(), 'amount');
    }

    public function getCurrency(): string
    {
        return ObjectFields::currency($this->data());
    }

    public function getPromoCode(): ?string
    {
        return ObjectFields::string($this->data(), 'promo_code');
    }

    /** True in the sandbox: no payment is made and the test account becomes active at once. */
    public function isSimulated(): bool
    {
        return ObjectFields::bool($this->data(), 'simulated');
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
