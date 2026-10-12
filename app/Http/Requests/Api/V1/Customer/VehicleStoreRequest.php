<?php

namespace App\Http\Requests\Api\V1\Customer;

use App\Rules\ValidVinRule;
use Illuminate\Foundation\Http\FormRequest;

class VehicleStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxYear = (string) (now()->year + 1);

        return [
            'make' => ['required', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:255'],
            'year' => ['required', 'integer', "between:1990,{$maxYear}"],
            'color' => ['required', 'string', 'max:255'],
            'plate_number' => ['required', 'string', 'max:20'],
            'vin' => ['nullable', 'string', new ValidVinRule(requireCheckDigit: true)],
            'registration_number' => ['nullable', 'string', 'max:255'],
            'vehicle_type' => ['sometimes', 'string', 'in:sedan,suv,pickup,van,truck,motorcycle,other'],
        ];
    }

    public function messages(): array
    {
        return [
            'vin.required' => 'رقم الشاصي (VIN) مطلوب.',
            'vin.string' => 'رقم الشاصي (VIN) يجب أن يكون نصًا.',
        ];
    }
}
