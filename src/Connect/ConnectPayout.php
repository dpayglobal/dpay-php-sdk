<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Payout ordered with an idempotency key. */
final class ConnectPayout
{
    public const STATUS_SUCCEEDED = 'succeeded';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_PENDING_RECONCILIATION = 'pending_reconciliation';
    public const STATUS_FAILED = 'failed';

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

    public function getId(): string
    {
        return ObjectFields::string($this->raw, 'id') ?? '';
    }

    /** One of the STATUS_* constants; the list is open. */
    public function getStatus(): string
    {
        return ObjectFields::string($this->raw, 'status') ?? '';
    }

    /** Decimal string in major units, e.g. `90.00`. */
    public function getAmount(): string
    {
        return ObjectFields::decimalString($this->raw, 'amount');
    }

    public function getCurrency(): string
    {
        return ObjectFields::currency($this->raw);
    }

    /** Masked account number of the seller. */
    public function getAccount(): ?string
    {
        return ObjectFields::string($this->raw, 'account');
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
