<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Result of onboarding->get(). */
final class OnboardingDetails extends Onboarding
{
    public function getNextAction(): ?NextAction
    {
        $data = ObjectFields::arrayOrNull($this->raw, 'next_action');

        return $data === null ? null : NextAction::fromArray($data);
    }

    /**
     * People invited to this onboarding, oldest first.
     *
     * @return array<int, Invitation>
     */
    public function getInvited(): array
    {
        return array_map([Invitation::class, 'fromArray'], ObjectFields::objects($this->raw, 'invited'));
    }
}
