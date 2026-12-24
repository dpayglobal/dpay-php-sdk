<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Money missing to execute a refund, in minor units (grosze). Zeros when nothing is missing. */
final class ConnectRefundMissing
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

    public function getSellerMissingMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'seller_missing_minor') ?? 0;
    }

    public function getOperatorMissingMinor(): int
    {
        return ObjectFields::intOrNull($this->raw, 'operator_missing_minor') ?? 0;
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
