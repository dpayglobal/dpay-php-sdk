<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Seller on the merchants->list() page. */
class Merchant
{
    /** @var array<mixed> */
    protected array $raw;

    /**
     * @param array<mixed> $raw
     */
    final protected function __construct(array $raw)
    {
        $this->raw = $raw;
    }

    /**
     * @param array<mixed> $data
     * @return static
     */
    public static function fromArray(array $data): self
    {
        return new static($data);
    }

    /** Null for a seller without your reference - such a seller cannot be used in other operations. */
    public function getRef(): ?string
    {
        return ObjectFields::string($this->raw, 'ref');
    }

    public function getChannel(): ?string
    {
        return ObjectFields::string($this->raw, 'channel');
    }

    /** OnboardingStatus; the list is open. */
    public function getStatus(): string
    {
        return ObjectFields::string($this->raw, 'status') ?? '';
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
