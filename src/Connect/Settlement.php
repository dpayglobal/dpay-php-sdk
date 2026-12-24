<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Settlement of a seller. Amounts are decimal strings in major units, e.g. `120.00`. */
final class Settlement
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

    public function getId(): int
    {
        return ObjectFields::intOrNull($this->raw, 'id') ?? 0;
    }

    /** 0 waiting, 1 processed, -1 failure (DPay\Payout\PayoutState). */
    public function getState(): int
    {
        return ObjectFields::intOrNull($this->raw, 'state') ?? 0;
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

    public function getCurrency(): string
    {
        return ObjectFields::currency($this->raw);
    }

    /** `Y-m-d H:i:s`, Polish time. */
    public function getCreatedAt(): ?string
    {
        return ObjectFields::string($this->raw, 'created_at');
    }

    /** When the transfer was sent to the bank; null until then. */
    public function getExportedAt(): ?string
    {
        return ObjectFields::string($this->raw, 'exported_at');
    }

    /** `standard`, `direct` or `paysafecard`; only in merchants->settlement(), null on the list. */
    public function getType(): ?string
    {
        return ObjectFields::string($this->raw, 'type');
    }

    /** Only in merchants->settlement(); null on the list. */
    public function isDeclined(): ?bool
    {
        $declined = ObjectFields::intOrNull($this->raw, 'declined');

        return $declined === null ? null : $declined === 1;
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
