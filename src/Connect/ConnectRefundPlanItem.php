<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Item of a refund plan (only with the `item_allocated` policy). Amounts in minor units (grosze). */
final class ConnectRefundPlanItem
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

    public function getItemRef(): string
    {
        return ObjectFields::string($this->raw, 'item_ref') ?? '';
    }

    public function getAmountMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'amount_minor') ?? 0;
    }

    public function getFeeRefundGrossMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'fee_refund_gross_minor') ?? 0;
    }

    public function getFeeRefundVatMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'fee_refund_vat_minor') ?? 0;
    }

    public function getFeeRefundNetMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'fee_refund_net_minor') ?? 0;
    }

    public function getCumulativeRefundedMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'cumulative_refunded_minor') ?? 0;
    }

    public function getCumulativeFeeRefundedMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'cumulative_fee_refunded_minor') ?? 0;
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
