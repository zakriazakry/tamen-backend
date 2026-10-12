<?php

namespace App\Rules;

use App\Support\Vin;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Reusable validation rule for a VIN (ISO 3779).
 *
 * Structural validation (17 chars, allowed alphabet) always runs. Pass
 * `new ValidVinRule(requireCheckDigit: true)` to additionally enforce the
 * position-9 check digit — do this only for markets that mandate it, since
 * many legitimate non-North-American VINs leave it unpopulated.
 */
class ValidVinRule implements ValidationRule
{
    public function __construct(private readonly bool $requireCheckDigit = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $message = Vin::validate($value, $this->requireCheckDigit);

        if ($message !== null) {
            $fail($message);
        }
    }
}
