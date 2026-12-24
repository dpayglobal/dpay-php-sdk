<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Consents for new sellers, required ones first. */
final class ConsentList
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

    public function getLocale(): ?string
    {
        return ObjectFields::string($this->raw, 'locale');
    }

    /** `business` or `creators`. */
    public function getAudience(): ?string
    {
        return ObjectFields::string($this->raw, 'audience');
    }

    /**
     * @return array<int, Consent>
     */
    public function getItems(): array
    {
        return array_map([Consent::class, 'fromArray'], ObjectFields::objects($this->raw, 'data'));
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
