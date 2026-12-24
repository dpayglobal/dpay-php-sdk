<?php

declare(strict_types=1);

namespace DPay\Webhook;

use DPay\Money;

/** The `partner_payout` object of partner_payout.* events: a payout of the partner itself, without getMerchantRef(). */
final class PartnerPayoutObject
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_DECLINED = 'declined';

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

    public function getCurrency(): string
    {
        return ObjectFields::currency($this->raw);
    }

    public function getAmount(): Money
    {
        return ObjectFields::money($this->raw, 'amount', $this->getCurrency());
    }

    public function getPaidAt(): ?string
    {
        return ObjectFields::string($this->raw, 'paid_at');
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
