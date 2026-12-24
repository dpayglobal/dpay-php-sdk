<?php

declare(strict_types=1);

namespace DPay\Webhook;

/** The `invitation` object of invitation.* events (dpay Connect partner). Decide by the event type: invitation.signed usually carries `completed`. */
final class InvitationObject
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

    /** Your `external_ref` of the invitation (not its numeric ID); null when it was created without one. */
    public function getId(): ?string
    {
        return ObjectFields::string($this->raw, 'id');
    }

    /** `representative` or `beneficial_owner`. */
    public function getRole(): ?string
    {
        return ObjectFields::string($this->raw, 'role');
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
