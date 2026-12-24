<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Amounts of the Connect ledger in minor units (grosze). */
final class ConnectBalanceAmounts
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

    public function getCurrency(): string
    {
        return ObjectFields::currency($this->raw);
    }

    public function getPendingMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'pending_minor') ?? 0;
    }

    public function getAvailableMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'available_minor') ?? 0;
    }

    public function getDelayedMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'delayed_minor') ?? 0;
    }

    public function getReservedMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'reserved_minor') ?? 0;
    }

    public function getRefundReservedMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'refund_reserved_minor') ?? 0;
    }

    public function getPayoutReservedMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'payout_reserved_minor') ?? 0;
    }

    public function isSimulated(): bool
    {
        return ObjectFields::bool($this->raw, 'is_simulated');
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
