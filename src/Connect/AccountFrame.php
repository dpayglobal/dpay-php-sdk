<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Address of the seller account view to embed in an iframe on your registered domain. */
final class AccountFrame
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

    /** Contains a secret token and works for a short time. Every call returns a new one - do not store it. */
    public function getEmbedUrl(): string
    {
        return ObjectFields::string($this->raw, 'embed_url') ?? '';
    }

    /** ISO 8601. */
    public function getExpiresAt(): string
    {
        return ObjectFields::string($this->raw, 'expires_at') ?? '';
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
