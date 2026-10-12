<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Precise decimal money maths backed by bcmath (never float/double).
 *
 * Every amount is stored as a string with a fixed scale (3 by default) so the
 * exact value round-trips through MySQL DECIMAL(18,3) without representation
 * error. Always route wallet arithmetic through this helper.
 */
class Money
{
    public const SCALE = 3;

    public static function normalize(mixed $value): string
    {
        $value = trim((string) $value);

        if ($value === '' || ! is_numeric($value)) {
            throw new InvalidArgumentException('قيمة مالية غير صحيحة');
        }

        $negative = str_starts_with($value, '-');
        $absolute = ltrim($value, '+-');

        // bcmath truncates; add half a unit at the target scale for a
        // deterministic round-half-up (never float-based, never random).
        $half = '0.'.str_repeat('0', self::SCALE).'5';
        $scaled = bcadd($absolute, $half, self::SCALE);

        $normalized = ($negative ? '-' : '').$scaled;

        // Collapse "-0.000" produced for negative zero.
        if (bccomp($normalized, '0', self::SCALE) === 0) {
            return '0.'.str_repeat('0', self::SCALE);
        }

        return $normalized;
    }

    public static function add(string $a, string $b): string
    {
        return self::normalize(bcadd($a, $b, self::SCALE));
    }

    public static function sub(string $a, string $b): string
    {
        return self::normalize(bcsub($a, $b, self::SCALE));
    }

    /** -1, 0 or 1 */
    public static function compare(string $a, string $b): int
    {
        return bccomp($a, $b, self::SCALE);
    }

    public static function isPositive(string $value): bool
    {
        return bccomp($value, '0', self::SCALE) > 0;
    }

    public static function isNegative(string $value): bool
    {
        return bccomp($value, '0', self::SCALE) < 0;
    }

    public static function isZero(string $value): bool
    {
        return bccomp($value, '0', self::SCALE) === 0;
    }
}
