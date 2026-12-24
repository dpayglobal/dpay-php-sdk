<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Result of onboarding->updateRepresentation(). */
final class OnboardingRepresentation extends Onboarding
{
    /** `solo`, `co_representative` or `proxy`. */
    public function getRepresentationMode(): string
    {
        return ObjectFields::string($this->raw, 'representation_mode') ?? '';
    }

    /** Whether other representatives must be invited or a power of attorney uploaded. */
    public function requiresInvitationOrPoa(): bool
    {
        return ObjectFields::bool($this->raw, 'requires_invitation_or_poa');
    }
}
