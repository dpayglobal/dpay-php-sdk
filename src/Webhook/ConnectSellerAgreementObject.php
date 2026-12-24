<?php

declare(strict_types=1);

namespace DPay\Webhook;

/** The `connect_seller_agreement` object of connect.seller_agreement.accepted events (dpay Connect partner). */
final class ConnectSellerAgreementObject
{
    public const STATUS_ACCEPTED = 'accepted';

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

    public function getId(): string
    {
        return ObjectFields::string($this->raw, 'id') ?? '';
    }

    public function getStatus(): ?string
    {
        return ObjectFields::string($this->raw, 'status');
    }

    /** Channel key; may be an empty string. */
    public function getChannel(): ?string
    {
        return ObjectFields::string($this->raw, 'channel');
    }

    public function getAcceptedAt(): ?string
    {
        return ObjectFields::string($this->raw, 'accepted_at');
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
