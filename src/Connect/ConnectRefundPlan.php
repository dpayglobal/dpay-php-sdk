<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** How a refund would be financed. Amounts in minor units (grosze); further fields are in getRaw(). */
final class ConnectRefundPlan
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

    /** `marketplace` or `isv`. */
    public function getModel(): string
    {
        return ObjectFields::string($this->raw, 'model') ?? '';
    }

    public function getCurrency(): string
    {
        return ObjectFields::currency($this->raw);
    }

    /** `retain`, `proportional` or `item_allocated`. */
    public function getRefundPolicy(): string
    {
        return ObjectFields::string($this->raw, 'refund_policy') ?? '';
    }

    /** Amount of this refund. */
    public function getRefundMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'refund_minor') ?? 0;
    }

    public function getFeeRefundNetMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'fee_refund_net_minor') ?? 0;
    }

    public function getFeeRefundVatMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'fee_refund_vat_minor') ?? 0;
    }

    /** Part of the seller fee returned with this refund. */
    public function getFeeRefundGrossMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'fee_refund_gross_minor') ?? 0;
    }

    public function getFeeTaxCode(): ?string
    {
        return ObjectFields::string($this->raw, 'fee_tax_code');
    }

    /** Zero or negative. */
    public function getSellerFeeAdjustmentMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'seller_fee_adjustment_minor') ?? 0;
    }

    /** Part paid by the seller; with getOperatorFundingMinor() it adds up to getRefundMinor(). */
    public function getSellerFundingMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'seller_funding_minor') ?? 0;
    }

    /** Part paid by the partner. */
    public function getOperatorFundingMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'operator_funding_minor') ?? 0;
    }

    /** Refunded so far, this refund included. */
    public function getCumulativeRefundedMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'cumulative_refunded_minor') ?? 0;
    }

    public function getCumulativeFeeRefundedMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'cumulative_fee_refunded_minor') ?? 0;
    }

    public function getCumulativeFeeVatRefundedMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'cumulative_fee_vat_refunded_minor') ?? 0;
    }

    /**
     * Empty outside the `item_allocated` policy.
     *
     * @return array<int, ConnectRefundPlanItem>
     */
    public function getItemRefunds(): array
    {
        return array_map([ConnectRefundPlanItem::class, 'fromArray'], ObjectFields::objects($this->raw, 'item_refunds'));
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
