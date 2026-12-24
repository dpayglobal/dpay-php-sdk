<?php

declare(strict_types=1);

namespace DPay\Connect;

/** Document for onboarding->uploadDocument(): PDF, PNG, JPG or TIFF, up to 5 MB. */
final class DocumentUpload
{
    public const TYPE_POWER_OF_ATTORNEY = 'power_of_attorney';
    public const TYPE_ID_CARD = 'id_card';
    public const TYPE_PASSPORT = 'passport';
    public const TYPE_BENEFICIAL_OWNER_DOC = 'beneficial_owner_doc';
    public const TYPE_KRS = 'krs';
    public const TYPE_CEIDG = 'ceidg';
    public const TYPE_OTHER = 'other';

    /** @var array<string, mixed> */
    private array $classification;

    private string $filename;

    private string $contents;

    /**
     * @param array<string, mixed> $classification
     */
    private function __construct(array $classification, string $filename, string $contents)
    {
        $this->classification = $classification;
        $this->filename = $filename;
        $this->contents = $contents;
    }

    /**
     * @param string $documentType one of the TYPE_* constants
     * @param string $subject whom or what the document concerns, up to 64 characters
     * @param string $filename with the extension - it decides the file type
     * @param string $contents raw bytes of the file (not base64)
     */
    public static function create(string $documentType, string $subject, string $filename, string $contents): self
    {
        return new self(['document_type' => $documentType, 'subject' => $subject], $filename, $contents);
    }

    /**
     * A document required for a regulated activity.
     *
     * @param int $documentId ID of the required document, received from dpay (not UploadedDocument::getDocumentId())
     * @param string $filename with the extension - it decides the file type
     * @param string $contents raw bytes of the file (not base64)
     */
    public static function regulated(int $documentId, string $filename, string $contents): self
    {
        return new self(['document_id' => $documentId], $filename, $contents);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->classification + ['filename' => $this->filename, 'content_base64' => base64_encode($this->contents)];
    }
}
