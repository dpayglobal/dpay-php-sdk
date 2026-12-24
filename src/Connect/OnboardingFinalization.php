<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Result of onboarding->finalize(): what is missing and the next step. */
final class OnboardingFinalization extends Onboarding
{
    public function getNextAction(): ?NextAction
    {
        $data = ObjectFields::arrayOrNull($this->raw, 'next_action');

        return $data === null ? null : NextAction::fromArray($data);
    }

    /**
     * Codes of missing data, e.g. `bank.account_missing`, `documents.required`; empty when complete. The list of codes is open.
     *
     * @return array<int, string>
     */
    public function getMissing(): array
    {
        return ObjectFields::strings($this->raw, 'missing');
    }

    public function isComplete(): bool
    {
        return ObjectFields::arrayOrNull($this->raw, 'missing') === [];
    }
}
