<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public const DEFAULT_CURRENCY = 'USD';

    public const MINOR_UNITS_PER_UNIT = 100;

    public static function toMinor(string $amount): int
    {
        $amount = trim($amount);

        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $amount, $matches)) {
            throw new InvalidArgumentException('Amount must be a positive number with at most two decimal places.');
        }

        $whole = (int) $matches[1];
        $fraction = (int) str_pad($matches[2] ?? '', 2, '0');

        return ($whole * self::MINOR_UNITS_PER_UNIT) + $fraction;
    }

    public static function toDecimal(int $minor): string
    {
        $sign = $minor < 0 ? '-' : '';
        $absolute = abs($minor);

        return sprintf('%s%d.%02d', $sign, intdiv($absolute, self::MINOR_UNITS_PER_UNIT), $absolute % self::MINOR_UNITS_PER_UNIT);
    }

    public static function format(int $minor, string $currency = self::DEFAULT_CURRENCY): string
    {
        $sign = $minor < 0 ? '-' : '';
        $absolute = abs($minor);
        $whole = intdiv($absolute, self::MINOR_UNITS_PER_UNIT);
        $fraction = $absolute % self::MINOR_UNITS_PER_UNIT;

        return sprintf('%s%s %s.%02d', $sign, strtoupper($currency), number_format($whole), $fraction);
    }

    public static function assertSupportedCurrency(string $currency): string
    {
        $currency = strtoupper($currency);

        if ($currency !== self::currency()) {
            throw new InvalidArgumentException("Unsupported currency [{$currency}].");
        }

        return $currency;
    }

    public static function currency(): string
    {
        return strtoupper((string) config('school.currency', self::DEFAULT_CURRENCY));
    }
}
