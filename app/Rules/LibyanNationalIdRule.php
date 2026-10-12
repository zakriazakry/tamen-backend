<?php

namespace App\Rules;

use App\Support\LibyanNationalId;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Reusable validation rule for the Libyan national ID.
 *
 * Usage: `'national_id' => ['required', 'string', new LibyanNationalIdRule]`.
 * All format/birth-year checks live in App\Support\LibyanNationalId, so this
 * rule and any service or console check always stay consistent.
 */
class LibyanNationalIdRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $message = LibyanNationalId::validate($value);

        if ($message !== null) {
            $fail($message);
        }
    }
}
