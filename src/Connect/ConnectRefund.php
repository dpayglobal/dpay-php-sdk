<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/**
 * Result of refunds->create(). A failed refund is a result too, not an exception: check isFailed(). While isPending(), repeat
 * the identical request with the same key to refresh the status, or wait for the refund.succeeded / refund.failed event.
 */
final class ConnectRefund
{
    public const STATUS_SUCCEEDED = 'succeeded';
    public const STATUS_FAILED = 'failed';
    public const STATUS_PENDING_FUNDING = 'pending_funding';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_PENDING_RECONCILIATION = 'pending_reconciliation';
    public const STATUS_RESERVED = 'reserved';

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

    /** Equal to the refund ID in refund.* events. */
    public function getId(): string
    {
        return ObjectFields::string($this->refund(), 'id') ?? '';
    }

    /** One of the STATUS_* constants; the list is open. */
    public function getStatus(): string
    {
        return ObjectFields::string($this->refund(), 'status') ?? '';
    }

    /** What is missing while the status is `pending_funding`. */
    public function getMissing(): ?ConnectRefundMissing
    {
        $data = ObjectFields::arrayOrNull($this->refund(), 'missing');

        return $data === null ? null : ConnectRefundMissing::fromArray($data);
    }

    public function isSucceeded(): bool
    {
        return $this->getStatus() === self::STATUS_SUCCEEDED;
    }

    public function isFailed(): bool
    {
        return $this->getStatus() === self::STATUS_FAILED;
    }

    public function isFinal(): bool
    {
        return $this->isSucceeded() || $this->isFailed();
    }

    /** The outcome is not known yet - also for a status this SDK version does not know. */
    public function isPending(): bool
    {
        return !$this->isFinal();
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
    private function refund(): array
    {
        return ObjectFields::arrayOrNull($this->raw, 'refund') ?? [];
    }
}
