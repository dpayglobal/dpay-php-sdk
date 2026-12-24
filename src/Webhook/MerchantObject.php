<?php

declare(strict_types=1);

namespace DPay\Webhook;

/** The `merchant` object of merchant.updated events (dpay Connect partner). */
final class MerchantObject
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

    /** The partner's reference of the seller, equal to WebhookEvent::getMerchantRef(). */
    public function getId(): string
    {
        return ObjectFields::string($this->raw, 'id') ?? '';
    }

    /** Onboarding status (DPay\Connect\OnboardingStatus); the list is open. */
    public function getStatus(): ?string
    {
        return ObjectFields::string($this->raw, 'status');
    }

    /** Channel key. */
    public function getChannel(): ?string
    {
        return ObjectFields::string($this->raw, 'channel');
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
