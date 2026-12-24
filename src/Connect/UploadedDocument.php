<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Result of onboarding->uploadDocument(). */
final class UploadedDocument extends Onboarding
{
    /** ID of the stored file, e.g. for `power_of_attorney_document_id` of an invitation. It is not the ID of a regulated document. */
    public function getDocumentId(): int
    {
        return ObjectFields::intOrNull($this->raw, 'document_id') ?? 0;
    }
}
