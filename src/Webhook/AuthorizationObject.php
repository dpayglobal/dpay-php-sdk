<?php

declare(strict_types=1);

namespace DPay\Webhook;

/** The `authorization` object of authorization.revoked events (dpay Connect partner): the seller withdrew all consents. No ID. */
final class AuthorizationObject
{
    public const STATUS_REVOKED = 'revoked';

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

    public function getStatus(): ?string
    {
        return ObjectFields::string($this->raw, 'status');
    }

    public function getRevokedAt(): ?string
    {
        return ObjectFields::string($this->raw, 'revoked_at');
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
