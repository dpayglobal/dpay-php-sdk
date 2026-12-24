<?php

declare(strict_types=1);

namespace DPay\Internal;

use DPay\Currency;
use DPay\Money;
use InvalidArgumentException;

/**
 * Local checks of Connect arguments - only those where the API would answer misleadingly or not at all. Everything else
 * is validated by the API.
 */
final class ConnectInput
{
    private const MAX_NEW_REF_LENGTH = 128;
    private const MAX_REGISTRATION_KEY_LENGTH = 190;

    /**
     * Seller reference. The API accepts other characters when an onboarding is created, but cannot find such a seller
     * later; `.` and `..` would be removed from the URL path.
     */
    public static function ref(string $ref, string $field = 'ref'): string
    {
        return self::segment($ref, $field);
    }

    /**
     * Checks `partner_external_ref` of a new onboarding.
     *
     * @param array<string, mixed> $data
     */
    public static function assertNewRef(array $data): void
    {
        $ref = $data['partner_external_ref'] ?? null;
        self::segment(is_string($ref) ? $ref : '', 'partner_external_ref');
        if (is_string($ref) && strlen($ref) > self::MAX_NEW_REF_LENGTH) {
            throw new InvalidArgumentException(sprintf('partner_external_ref must be at most %d characters', self::MAX_NEW_REF_LENGTH));
        }
    }

    /** A value placed in the URL path. */
    public static function segment(string $value, string $field): string
    {
        if (preg_match('/^[A-Za-z0-9._-]+\z/', $value) !== 1 || $value === '.' || $value === '..') {
            throw new InvalidArgumentException(sprintf('%s must be non-empty and contain only letters, digits, ".", "_" and "-"', $field));
        }

        return $value;
    }

    public static function id(int $id, string $field): string
    {
        if ($id < 1) {
            throw new InvalidArgumentException(sprintf('%s must be a positive integer', $field));
        }

        return (string) $id;
    }

    /**
     * Idempotency key of a payment registration: 1-190 printable ASCII characters, spaces around it removed as the API
     * removes them.
     */
    public static function registrationKey(string $key): string
    {
        $key = trim($key);
        if (strlen($key) > self::MAX_REGISTRATION_KEY_LENGTH || preg_match('/^[\x20-\x7E]+\z/', $key) !== 1) {
            throw new InvalidArgumentException(sprintf('Idempotency key must be 1-%d printable ASCII characters', self::MAX_REGISTRATION_KEY_LENGTH));
        }

        return $key;
    }

    /** Idempotency key of a refund or a payout. */
    public static function operationKey(string $key): string
    {
        if (preg_match('/^[A-Za-z0-9_.:-]{1,100}\z/', $key) !== 1) {
            throw new InvalidArgumentException('Idempotency key must be 1-100 characters: letters, digits, "_", ".", ":" and "-"');
        }

        return $key;
    }

    public static function pln(Money $amount, string $field): Money
    {
        if ($amount->getCurrency() !== Currency::PLN) {
            throw new InvalidArgumentException(sprintf('%s must be in PLN - dpay Connect supports no other currency', $field));
        }

        return $amount;
    }

    private function __construct()
    {
    }
}
