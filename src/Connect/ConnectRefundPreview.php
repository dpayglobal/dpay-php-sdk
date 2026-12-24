<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Result of refunds->preview(). Nothing is ordered or reserved. */
final class ConnectRefundPreview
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

    public function canRequest(): bool
    {
        return ObjectFields::bool($this->preview(), 'can_request');
    }

    /** Why the refund cannot be ordered now, e.g. `REFUND_IN_PROGRESS`; the list is open. */
    public function getReason(): ?string
    {
        return ObjectFields::string($this->preview(), 'reason');
    }

    /** `sufficient`, or `pending_funding` when the refund would wait for money - see getMissing(). */
    public function getFundingStatus(): ?string
    {
        return ObjectFields::string($this->preview(), 'funding_status');
    }

    public function getMissing(): ?ConnectRefundMissing
    {
        $data = ObjectFields::arrayOrNull($this->preview(), 'missing');

        return $data === null ? null : ConnectRefundMissing::fromArray($data);
    }

    /** Null when canRequest() is false. */
    public function getPlan(): ?ConnectRefundPlan
    {
        $data = ObjectFields::arrayOrNull($this->preview(), 'plan');

        return $data === null ? null : ConnectRefundPlan::fromArray($data);
    }

    /** ID of the refund already in progress. */
    public function getRefundId(): ?string
    {
        return ObjectFields::string($this->preview(), 'refund_id');
    }

    /** Status of the refund already in progress. */
    public function getRefundStatus(): ?string
    {
        return ObjectFields::string($this->preview(), 'status');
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
    private function preview(): array
    {
        return ObjectFields::arrayOrNull($this->raw, 'preview') ?? [];
    }
}
