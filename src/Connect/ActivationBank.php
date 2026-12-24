<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Bank available for the activation payment or the account ownership check. */
final class ActivationBank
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

    /** Pass it to activation->start() or verifyOwner(). */
    public function getBankId(): string
    {
        return ObjectFields::string($this->raw, 'bank_id') ?? '';
    }

    public function getBankName(): string
    {
        return ObjectFields::string($this->raw, 'bank_name') ?? '';
    }

    public function getLogo(): ?string
    {
        return ObjectFields::string($this->raw, 'logo');
    }

    public function getCountry(): ?string
    {
        return ObjectFields::string($this->raw, 'country');
    }

    public function supportsSenderAccount(): bool
    {
        return ObjectFields::bool($this->raw, 'supports_sender_account');
    }

    public function supportsSoleTraderOnRetail(): bool
    {
        return ObjectFields::bool($this->raw, 'supports_sole_trader_on_retail');
    }

    public function supportsRetail(): bool
    {
        return ObjectFields::bool($this->raw, 'supports_retail');
    }

    public function supportsCompany(): bool
    {
        return ObjectFields::bool($this->raw, 'supports_company');
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
