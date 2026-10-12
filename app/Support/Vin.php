<?php

namespace App\Support;

/**
 * Central validation logic for a Vehicle Identification Number (VIN).
 *
 * Implements the ISO 3779 / ISO 3780 structure universally used since 1981:
 *   - 17 characters;
 *   - upper-case letters and digits only, excluding I, O and Q (easily confused
 *     with 1 and 0);
 *   - positions 1-3 WMI, 4-8 VDS, 9 check digit, 10-17 VIS.
 *
 * The position-9 check digit is computed with the transliteration table and the
 * positional weights defined by ISO 3779 (also mandated by NHTSA 49 CFR 565).
 * It is only enforced when explicitly requested, because many legitimate
 * non-North-American VINs (e.g. Korean, Japanese and European builds) do not
 * populate it. Never invent an alternate algorithm here.
 */
class Vin
{
    public const LENGTH = 17;

    /** Positional weights, index 8 (position 9) is the check digit itself. */
    private const WEIGHTS = [8, 7, 6, 5, 4, 3, 2, 10, 0, 9, 8, 7, 6, 5, 4, 3, 2];

    /** ISO 3779 transliteration: letters map to their numeric value. */
    private const TRANSLITERATION = [
        '0' => 0, '1' => 1, '2' => 2, '3' => 3, '4' => 4,
        '5' => 5, '6' => 6, '7' => 7, '8' => 8, '9' => 9,
        'A' => 1, 'B' => 2, 'C' => 3, 'D' => 4, 'E' => 5, 'F' => 6, 'G' => 7,
        'H' => 8, 'J' => 1, 'K' => 2, 'L' => 3, 'M' => 4, 'N' => 5, 'P' => 7,
        'R' => 9, 'S' => 2, 'T' => 3, 'U' => 4, 'V' => 5, 'W' => 6, 'X' => 7,
        'Y' => 8, 'Z' => 9,
    ];

    /** Upper-case, trimmed — VINs are case-insensitive. */
    public static function normalize(mixed $value): string
    {
        if (! is_string($value) && ! is_int($value)) {
            return '';
        }

        return strtoupper(trim((string) $value));
    }

    public static function isValid(mixed $value, bool $requireCheckDigit = false): bool
    {
        return static::validate($value, $requireCheckDigit) === null;
    }

    /**
     * Returns the Arabic error message when invalid, or null when valid.
     */
    public static function validate(mixed $value, bool $requireCheckDigit = false): ?string
    {
        $vin = static::normalize($value);

        if (strlen($vin) !== static::LENGTH || ! preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $vin)) {
            return static::message();
        }

        if ($requireCheckDigit && ! static::hasValidCheckDigit($vin)) {
            return static::checkDigitMessage();
        }

        return null;
    }

    /** The check digit (0-9 or X) a VIN should carry at position 9, or null. */
    public static function checkDigit(mixed $value): ?string
    {
        $vin = static::normalize($value);

        if (strlen($vin) !== static::LENGTH) {
            return null;
        }

        $sum = 0;

        for ($i = 0; $i < static::LENGTH; $i++) {
            $char = $vin[$i];

            if (! array_key_exists($char, self::TRANSLITERATION)) {
                return null;
            }

            $sum += self::TRANSLITERATION[$char] * self::WEIGHTS[$i];
        }

        $remainder = $sum % 11;

        return $remainder === 10 ? 'X' : (string) $remainder;
    }

    public static function hasValidCheckDigit(mixed $value): bool
    {
        $vin = static::normalize($value);
        $expected = static::checkDigit($vin);

        return $expected !== null
            && strlen($vin) === static::LENGTH
            && $vin[8] === $expected;
    }

    public static function message(): string
    {
        return 'رقم الشاصي (VIN) غير صحيح: يجب أن يتكوّن من 17 خانة بأرقام وحروف فقط، مع استثناء الحروف I و O و Q.';
    }

    public static function checkDigitMessage(): string
    {
        return 'رقم الشاصي (VIN) غير صحيح: خانة التحقق رقم 9 لا تطابق القيمة المحسوبة حسب معيار ISO 3779.';
    }
}
