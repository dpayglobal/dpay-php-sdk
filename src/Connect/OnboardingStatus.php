<?php

declare(strict_types=1);

namespace DPay\Connect;

/** Known values of the onboarding status. The list is open - treat an unknown value as "in progress". */
final class OnboardingStatus
{
    /** Draft created, contact not verified. */
    public const STARTED = 'started';
    public const IN_PROGRESS = 'in_progress';
    /** Agreement ready, nobody signed yet. */
    public const AWAITING_SIGNATURE = 'awaiting_signature';
    public const PARTIALLY_SIGNED = 'partially_signed';
    /** All signatures collected. */
    public const AGREEMENT_SIGNED = 'agreement_signed';
    /** Waiting for the activation payment. */
    public const PENDING_TRANSFER = 'pending_transfer';
    /** Account active. */
    public const COMPLETED = 'completed';
    public const UNDER_REVIEW = 'under_review';
    /** Blocked, or the relationship has ended (also after `completed`). */
    public const BLOCKED = 'blocked';

    private function __construct()
    {
    }
}
