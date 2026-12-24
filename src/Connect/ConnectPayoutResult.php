<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/**
 * Result of payouts->create(). The API has two answers, depending on the terms of the seller's channel:
 * - with a payout object: getPayout() is set, and a failed payout is a result too, not an exception - check isFailed();
 * - without it: getStatus() is `queued` or `in_progress`, with getMessage() and (when queued) getAvailable().
 */
final class ConnectPayoutResult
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

    /** `success`, `pending`, `error`, `queued` or `in_progress`; the list is open. For a payout object see its own status. */
    public function getStatus(): string
    {
        return ObjectFields::string($this->raw, 'status') ?? '';
    }

    public function getPayout(): ?ConnectPayout
    {
        $data = ObjectFields::arrayOrNull($this->raw, 'payout');

        return $data === null ? null : ConnectPayout::fromArray($data);
    }

    /** Balance ordered for payout; only in the answer without a payout object. */
    public function getAvailable(): ?MerchantBalance
    {
        $data = ObjectFields::arrayOrNull($this->raw, 'available');

        return $data === null ? null : MerchantBalance::fromArray($data);
    }

    public function getMessage(): ?string
    {
        return ObjectFields::string($this->raw, 'message');
    }

    /** Sandbox answer without a payout object: no transfer is made. */
    public function isSimulated(): bool
    {
        return ObjectFields::bool($this->raw, 'simulated');
    }

    public function isSucceeded(): bool
    {
        $payout = $this->getPayout();

        return $payout !== null && $payout->getStatus() === ConnectPayout::STATUS_SUCCEEDED;
    }

    public function isFailed(): bool
    {
        $payout = $this->getPayout();

        return $payout !== null && $payout->getStatus() === ConnectPayout::STATUS_FAILED;
    }

    public function isFinal(): bool
    {
        return $this->isSucceeded() || $this->isFailed();
    }

    /** Accepted, the outcome is not known yet - also for a status this SDK version does not know. */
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
}
