<?php

namespace App\Support;

/**
 * Central validation logic for the Libyan national ID number.
 *
 * Format: exactly 12 digits, where
 *   - digit 1 is the gender (1 = male, 2 = female);
 *   - digits 2-5 are the 4-digit birth year (YYYY);
 *   - digits 6-12 are the remaining national identifier digits.
 *
 * This class validates the project's documented format only. It does not claim
 * the number is registered with any Libyan authority, and it deliberately does
 * not invent an unverified check-digit algorithm. Keep this as the single
 * source of truth so every write path (HTTP, service, console) stays in sync.
 */
class LibyanNationalId
{
    public const LENGTH = 12;

    public const MIN_BIRTH_YEAR = 1900;

    private const GENDER_MALE = '1';

    private const GENDER_FEMALE = '2';

    /**
     * Returns the Arabic error message when invalid, or null when the value is
     * a valid national ID.
     */
    public static function validate(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return static::message();
        }

        $value = (string) $value;

        if ($value === '' || ! ctype_digit($value)) {
            return static::message();
        }

        if (strlen($value) !== static::LENGTH) {
            return static::message();
        }

        $gender = $value[0];

        if ($gender !== self::GENDER_MALE && $gender !== self::GENDER_FEMALE) {
            return static::message();
        }

        $birthYear = static::birthYear($value);
        $currentYear = (int) date('Y');

        if ($birthYear < static::MIN_BIRTH_YEAR || $birthYear > $currentYear) {
            return static::message();
        }

        return null;
    }

    public static function isValid(mixed $value): bool
    {
        return static::validate($value) === null;
    }

    /** Gendered reading of the first digit, or null when the ID is invalid. */
    public static function gender(mixed $value): ?string
    {
        if (! static::isValid($value)) {
            return null;
        }

        return (string) $value[0] === self::GENDER_MALE ? 'male' : 'female';
    }

    /** 4-digit birth year encoded in digits 2-5, or null when invalid. */
    public static function birthYear(mixed $value): ?int
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $value = (string) $value;

        if (strlen($value) !== static::LENGTH || ! ctype_digit($value)) {
            return null;
        }

        return (int) substr($value, 1, 4);
    }

    public static function message(): string
    {
        return 'الرقم الوطني غير صحيح: يجب أن يتكوّن من 12 رقمًا فقط، يبدأ بـ 1 للذكور أو 2 للإناث، مع سنة ميلاد صحيحة.';
    }
}
