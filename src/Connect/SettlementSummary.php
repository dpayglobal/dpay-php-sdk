<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Totals of the whole settlement, not of the returned page. Amounts are decimal strings in major units. */
final class SettlementSummary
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

    public function getNet(): string
    {
        return ObjectFields::decimalString($this->raw, 'net');
    }

    public function getFee(): string
    {
        return ObjectFields::decimalString($this->raw, 'fee');
    }

    public function getGross(): string
    {
        return ObjectFields::decimalString($this->raw, 'gross');
    }

    public function getCount(): int
    {
        return ObjectFields::intOrNull($this->raw, 'count') ?? 0;
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
