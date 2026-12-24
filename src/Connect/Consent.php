<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** One consent text shown to a new seller. */
final class Consent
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

    /** ID to pass in `consents` of onboarding->create(). It changes with every new version of the text. */
    public function getId(): int
    {
        return ObjectFields::intOrNull($this->raw, 'id') ?? 0;
    }

    /** Stable name, e.g. `terms`, `privacy`. */
    public function getKey(): string
    {
        return ObjectFields::string($this->raw, 'key') ?? '';
    }

    public function getVersion(): string
    {
        return ObjectFields::string($this->raw, 'version') ?? '';
    }

    public function isRequired(): bool
    {
        return ObjectFields::bool($this->raw, 'required');
    }

    public function getTitle(): string
    {
        return ObjectFields::string($this->raw, 'title') ?? '';
    }

    public function getContentMarkdown(): string
    {
        return ObjectFields::string($this->raw, 'content_markdown') ?? '';
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
