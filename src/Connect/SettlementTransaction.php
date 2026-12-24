<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Payment in a settlement. Amounts are decimal strings in major units. */
final class SettlementTransaction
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

    public function getPaymentId(): ?string
    {
        return ObjectFields::string($this->raw, 'payment_id');
    }

    /** `Y-m-d H:i:s`, Polish time. */
    public function getDate(): ?string
    {
        return ObjectFields::string($this->raw, 'date');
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

    public function getServiceId(): ?int
    {
        return ObjectFields::intOrNull($this->raw, 'service_id');
    }

    public function getServiceName(): ?string
    {
        return ObjectFields::string($this->raw, 'service_name');
    }

    public function getCustom(): ?string
    {
        return ObjectFields::string($this->raw, 'custom');
    }

    public function getIpksef(): ?string
    {
        return ObjectFields::string($this->raw, 'ipksef');
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
