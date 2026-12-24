<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Onboarding of a seller - the fields every onboarding operation returns. */
class Onboarding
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

    /** dpay account ID. */
    public function getId(): int
    {
        return ObjectFields::intOrNull($this->raw, 'id') ?? 0;
    }

    /** The partner's own reference of the seller. */
    public function getRef(): string
    {
        return ObjectFields::string($this->raw, 'ref') ?? '';
    }

    /** Channel key. */
    public function getChannel(): string
    {
        return ObjectFields::string($this->raw, 'channel') ?? '';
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
