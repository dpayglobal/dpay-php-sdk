<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/**
 * Ledger row of a seller. For a seller you onboarded the list also holds refunds, captures and balance charges: their
 * getPaymentId() has a prefix (e.g. `ZWROT-`, `CAPTURE-`, `CHARGE-`) and the value can be negative, so summing the
 * values gives net movements, not sales. A refund of a Connect payment adds no row, it only raises getRefundedAmountMinor().
 */
final class MerchantTransaction
{
    /** Expired or cancelled. */
    public const STATUS_CANCELED = -1;
    public const STATUS_CREATED = 0;
    public const STATUS_PAID = 1;
    public const STATUS_PROCESSING = 2;
    public const STATUS_CAPTURED = 3;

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

    /** UUID of a payment, or a prefixed ID of another row. */
    public function getPaymentId(): string
    {
        return ObjectFields::string($this->raw, 'payment_id') ?? '';
    }

    /** Decimal string in major units, e.g. `149.00`; can be negative. The API does not report the currency. */
    public function getValue(): string
    {
        return ObjectFields::decimalString($this->raw, 'value');
    }

    /** One of the STATUS_* constants. */
    public function getStatus(): int
    {
        return ObjectFields::intOrNull($this->raw, 'status') ?? 0;
    }

    /** Free text; `0` when no method was chosen. */
    public function getPaymentMethod(): string
    {
        return ObjectFields::string($this->raw, 'payment_method') ?? '';
    }

    /** Refunded amount in minor units (grosze), unlike getValue(). */
    public function getRefundedAmountMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'refunded_amount') ?? 0;
    }

    /** `Y-m-d H:i:s`, Polish time. */
    public function getCreatedAt(): ?string
    {
        return ObjectFields::string($this->raw, 'created_at');
    }

    /** `Y-m-d H:i:s`, Polish time. */
    public function getPaidAt(): ?string
    {
        return ObjectFields::string($this->raw, 'paid_at');
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
