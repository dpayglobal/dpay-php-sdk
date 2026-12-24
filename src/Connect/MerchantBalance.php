<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Money;
use DPay\Webhook\ObjectFields;

/** Balance of a seller. Amounts may be zero or negative. */
final class MerchantBalance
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

    public function getTransfer(): Money
    {
        return ObjectFields::decimal($this->raw, 'transfer');
    }

    public function getPaysafecard(): Money
    {
        return ObjectFields::decimal($this->raw, 'paysafecard');
    }

    public function getTotal(): Money
    {
        return ObjectFields::decimal($this->raw, 'total');
    }

    public function getCurrency(): string
    {
        return ObjectFields::currency($this->raw);
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
