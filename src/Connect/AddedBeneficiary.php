<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Result of onboarding->addBeneficiary(). */
final class AddedBeneficiary extends Onboarding
{
    /** Store it - the API does not list beneficiaries, and removeBeneficiary() needs it. */
    public function getBeneficiaryUuid(): string
    {
        return ObjectFields::string($this->raw, 'beneficiary_uuid') ?? '';
    }
}
