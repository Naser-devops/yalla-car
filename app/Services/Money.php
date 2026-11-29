<?php

namespace App\Services;

final class Money
{
    public static function minor(string $value, int $precision = 3): int
    {
        if (! preg_match('/^\d{1,9}(?:\.\d{1,'.$precision.'})?$/', $value)) {
            throw new \InvalidArgumentException('Invalid monetary amount.');
        }
        [$whole,$fraction] = array_pad(explode('.', $value, 2), 2, '');

        return (int) $whole * (10 ** $precision) + (int) str_pad($fraction, $precision, '0');
    }

    public static function decimal(int $value): string
    {
        return intdiv($value, 1000).'.'.str_pad((string) ($value % 1000), 3, '0', STR_PAD_LEFT);
    }

    public static function percentage(int $value, string $rate): int
    {
        return intdiv($value * self::minor($rate, 2) + 5000, 10000);
    }
}
