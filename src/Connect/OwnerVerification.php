<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Result of activation->verifyOwner(). */
final class OwnerVerification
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

    /** Address of the bank to open for the seller. */
    public function getRedirectUrl(): ?string
    {
        return ObjectFields::string($this->data(), 'redirect_url');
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
    private function data(): array
    {
        return ObjectFields::arrayOrNull($this->raw, 'data') ?? [];
    }
}
