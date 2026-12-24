<?php

declare(strict_types=1);

namespace DPay\Webhook;

/** The `reverification` object of reverification.submitted events (dpay Connect partner). */
final class ReverificationObject
{
    public const STATUS_SUBMITTED = 'submitted';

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

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
