<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Invitation of a representative or a beneficial owner of a company. */
final class Invitation
{
    public const ROLE_REPRESENTATIVE = 'representative';
    public const ROLE_BENEFICIAL_OWNER = 'beneficial_owner';

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONTACT_VERIFIED = 'contact_verified';
    public const STATUS_IDENTITY_IN_PROGRESS = 'identity_in_progress';
    public const STATUS_IDENTITY_VERIFIED = 'identity_verified';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';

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

    public function getInvitationId(): int
    {
        return ObjectFields::intOrNull($this->raw, 'invitation_id') ?? 0;
    }

    public function getRole(): string
    {
        return ObjectFields::string($this->raw, 'role') ?? '';
    }

    public function getExternalRef(): ?string
    {
        return ObjectFields::string($this->raw, 'external_ref');
    }

    /** Personal link of the invited person. It contains a secret token - do not log it. */
    public function getHostedUrl(): string
    {
        return ObjectFields::string($this->raw, 'hosted_url') ?? '';
    }

    /** One of the STATUS_* constants; the list is open. */
    public function getStatus(): string
    {
        return ObjectFields::string($this->raw, 'status') ?? '';
    }

    /** ISO 8601. */
    public function getExpiresAt(): string
    {
        return ObjectFields::string($this->raw, 'expires_at') ?? '';
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
