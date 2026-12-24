<?php

declare(strict_types=1);

namespace DPay\Tests\Support;

use stdClass;
use UnexpectedValueException;

/** Typed access to decoded JSON fixtures. */
final class Json
{
    /**
     * @return array<string, mixed>
     */
    public static function file(string $path): array
    {
        return self::map(json_decode((string) file_get_contents($path), true));
    }

    /**
     * @param mixed $value
     * @return array<string, mixed>
     */
    public static function map($value): array
    {
        if (!is_array($value)) {
            throw new UnexpectedValueException('Expected an object');
        }
        $map = [];
        foreach ($value as $key => $item) {
            $map[(string) $key] = $item;
        }

        return $map;
    }

    /**
     * @param mixed $value
     * @return array<int, array<string, mixed>>
     */
    public static function maps($value): array
    {
        return array_map([self::class, 'map'], array_values(self::map($value)));
    }

    /**
     * @param mixed $value
     * @return array<string, string>
     */
    public static function stringMap($value): array
    {
        return array_map([self::class, 'string'], self::map($value));
    }

    /**
     * @param mixed $value
     * @return array<int, string>
     */
    public static function strings($value): array
    {
        return array_values(self::stringMap($value));
    }

    /**
     * @param mixed $value
     */
    public static function string($value): string
    {
        if (!is_string($value)) {
            throw new UnexpectedValueException('Expected a string');
        }

        return $value;
    }

    /**
     * @param mixed $value
     */
    public static function int($value): int
    {
        if (!is_int($value)) {
            throw new UnexpectedValueException('Expected an integer');
        }

        return $value;
    }

    /**
     * JSON with object keys sorted, keeping the difference between `{}` and `[]` - for comparing documents.
     */
    public static function canonical(string $json): string
    {
        return (string) json_encode(self::sorted(json_decode($json, false, 512, JSON_THROW_ON_ERROR)), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function sorted($value)
    {
        if ($value instanceof stdClass) {
            $data = array_map([self::class, 'sorted'], get_object_vars($value));
            ksort($data, SORT_STRING);

            return (object) $data;
        }

        return is_array($value) ? array_map([self::class, 'sorted'], $value) : $value;
    }

    private function __construct()
    {
    }
}
