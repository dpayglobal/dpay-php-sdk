<?php

declare(strict_types=1);

namespace DPay\Connect;

use Closure;
use InvalidArgumentException;

/**
 * Partner API key. The value is kept in a closure, so var_dump(), print_r(), var_export() and an array cast of a client
 * do not show it, and serialize() fails.
 *
 * @internal
 */
final class ApiKey
{
    private const PATTERN = '/^dp_(live|test)_[0-9A-Za-z]{36}\z/';

    /** @var Closure(): string */
    private Closure $value;

    /**
     * @param mixed $value
     */
    public function __construct(
        #[\SensitiveParameter]
        $value
    ) {
        if (!is_string($value) || preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidArgumentException('Option "api_key" is required and must be a dpay Connect API key (dp_live_... or dp_test_..., 44 characters)');
        }
        $this->value = static function () use ($value): string {
            return $value;
        };
    }

    public function reveal(): string
    {
        return ($this->value)();
    }

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['value' => '***'];
    }
}
