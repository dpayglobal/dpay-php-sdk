<?php

declare(strict_types=1);

namespace DPay\Webhook;

use DPay\Currency;
use DPay\Money;

/**
 * @internal readers shared by the webhook object models and the Connect models
 */
final class ObjectFields
{
    /**
     * @param array<mixed> $data
     */
    public static function string(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_string($value) || is_int($value) ? (string) $value : null;
    }

    /**
     * @param array<mixed> $data
     */
    public static function intOrNull(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;

        return is_int($value) ? $value : null;
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>|null
     */
    public static function arrayOrNull(array $data, string $key): ?array
    {
        $value = $data[$key] ?? null;

        return is_array($value) ? $value : null;
    }

    /**
     * `currency` of the object, PLN when missing or invalid.
     *
     * @param array<mixed> $data
     */
    public static function currency(array $data): string
    {
        $currency = $data['currency'] ?? null;

        return is_string($currency) && Currency::isValid($currency) ? $currency : Currency::PLN;
    }

    /**
     * Amount in minor units (an integer in the payload); 0 when missing.
     *
     * @param array<mixed> $data
     */
    public static function money(array $data, string $key, string $currency): Money
    {
        $minor = $data[$key] ?? null;

        return Money::of(is_int($minor) ? $minor : 0, $currency);
    }

    /**
     * True only for the JSON value `true`.
     *
     * @param array<mixed> $data
     */
    public static function bool(array $data, string $key): bool
    {
        return ($data[$key] ?? null) === true;
    }

    /**
     * @param array<mixed> $data
     */
    public static function boolOrNull(array $data, string $key): ?bool
    {
        $value = $data[$key] ?? null;

        return is_bool($value) ? $value : null;
    }

    /**
     * @param array<mixed> $data
     * @return array<int, string>
     */
    public static function strings(array $data, string $key): array
    {
        return array_values(array_filter(self::arrayOrNull($data, $key) ?? [], 'is_string'));
    }

    /**
     * @param array<mixed> $data
     * @return array<int, array<mixed>>
     */
    public static function objects(array $data, string $key): array
    {
        return array_values(array_filter(self::arrayOrNull($data, $key) ?? [], 'is_array'));
    }

    /**
     * Amount sent as a JSON number in major units, in the `currency` of the same object; 0 when missing.
     *
     * @param array<mixed> $data
     */
    public static function decimal(array $data, string $key): Money
    {
        $currency = self::currency($data);

        return Money::tryFromApiNumber($data[$key] ?? null, $currency) ?? Money::of(0, $currency);
    }

    /**
     * Decimal amount in major units, as a string. The API sends it as a string, but not under every condition - a JSON
     * number is written with 2 decimal places. `0.00` when missing.
     *
     * @param array<mixed> $data
     */
    public static function decimalString(array $data, string $key): string
    {
        $value = $data[$key] ?? null;
        if (is_int($value) || is_float($value)) {
            return sprintf('%.2F', $value);
        }

        return is_string($value) && $value !== '' ? $value : '0.00';
    }

    private function __construct()
    {
    }
}
