<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Balance from on-behalf payments of a seller, separately for live and sandbox. */
final class ConnectBalance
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

    public function getStatus(): string
    {
        return ObjectFields::string($this->raw, 'status') ?? '';
    }

    public function getCurrency(): string
    {
        return ObjectFields::currency($this->raw);
    }

    public function getLive(): ?ConnectBalanceAmounts
    {
        $data = ObjectFields::arrayOrNull($this->raw, 'live');

        return $data === null ? null : ConnectBalanceAmounts::fromArray($data);
    }

    public function getSandbox(): ?ConnectBalanceAmounts
    {
        $data = ObjectFields::arrayOrNull($this->raw, 'sandbox');

        return $data === null ? null : ConnectBalanceAmounts::fromArray($data);
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
