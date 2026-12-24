<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Payout\PageMeta;
use DPay\Webhook\ObjectFields;

/** Result of merchants->settlement(): header, totals and one page of payments. */
final class SettlementDetails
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

    public function getSettlement(): Settlement
    {
        return Settlement::fromArray(ObjectFields::arrayOrNull($this->raw, 'settlement') ?? []);
    }

    public function getSummary(): SettlementSummary
    {
        return SettlementSummary::fromArray(ObjectFields::arrayOrNull($this->raw, 'summary') ?? []);
    }

    /**
     * Empty on a page past the end.
     *
     * @return array<int, SettlementTransaction>
     */
    public function getTransactions(): array
    {
        return array_map([SettlementTransaction::class, 'fromArray'], ObjectFields::objects($this->raw, 'transactions'));
    }

    /** The next page exists when getMeta()->hasMore(). */
    public function getMeta(): PageMeta
    {
        return PageMeta::fromArray(ObjectFields::arrayOrNull($this->raw, 'meta') ?? []);
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
