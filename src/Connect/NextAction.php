<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** What the seller has to do next. */
final class NextAction
{
    public const TYPE_CONTINUE_ONBOARDING = 'continue_onboarding';
    public const TYPE_SIGN_CONNECT_SELLER_AGREEMENT = 'sign_connect_seller_agreement';
    public const TYPE_AWAIT_CONNECT_ACTIVATION = 'await_connect_activation';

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

    /** One of the TYPE_* constants; the list is open. */
    public function getType(): string
    {
        return ObjectFields::string($this->raw, 'type') ?? '';
    }

    /** Onboarding status, or a status of its own for the other types. */
    public function getStatus(): string
    {
        return ObjectFields::string($this->raw, 'status') ?? '';
    }

    /** Address to open for the seller; a secret link, do not log it. Null when there is nothing to open. */
    public function getUrl(): ?string
    {
        return ObjectFields::string($this->raw, 'url');
    }

    /** Whether the address may be opened in an iframe on your registered domain. */
    public function isEmbeddable(): bool
    {
        return ObjectFields::bool($this->raw, 'embeddable');
    }

    /** ISO 8601, null when the address does not expire or there is none. */
    public function getExpiresAt(): ?string
    {
        return ObjectFields::string($this->raw, 'expires_at');
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
