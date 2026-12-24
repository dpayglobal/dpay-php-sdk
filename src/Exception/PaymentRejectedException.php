<?php

declare(strict_types=1);

namespace DPay\Exception;

final class PaymentRejectedException extends ApiErrorException
{
    private ?string $errorDescription = null;

    private bool $idempotentReplay = false;

    /**
     * @param array<mixed> $data
     */
    public static function fromResponse(array $data, bool $idempotentReplay = false): self
    {
        $message = isset($data['msg']) && is_string($data['msg']) ? $data['msg'] : 'Payment rejected';
        $additional = is_array($data['additionalInfo'] ?? null) ? $data['additionalInfo'] : [];
        $errorCode = isset($additional['error']) && is_string($additional['error']) ? $additional['error'] : null;
        $rawBody = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $transactionId = $data['transactionId'] ?? null;

        $exception = new self(
            $message,
            200,
            $errorCode,
            [],
            $rawBody === false ? '' : $rawBody,
            null,
            is_scalar($transactionId) ? (string) $transactionId : null
        );
        $exception->idempotentReplay = $idempotentReplay;
        if (isset($additional['error_description']) && is_string($additional['error_description'])) {
            $exception->errorDescription = $additional['error_description'];
        }

        return $exception;
    }

    /**
     * True when the API repeated the decline of an earlier request with the same idempotency key (ConnectClient only) -
     * a new attempt needs a new key.
     */
    public function isIdempotentReplay(): bool
    {
        return $this->idempotentReplay;
    }

    /** Provider's description of the decline, when it sent one. */
    public function getErrorDescription(): ?string
    {
        return $this->errorDescription;
    }
}
