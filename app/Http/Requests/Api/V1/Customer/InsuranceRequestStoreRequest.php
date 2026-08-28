<?php

namespace App\Http\Requests\Api\V1\Customer;

use Illuminate\Foundation\Http\FormRequest;

class InsuranceRequestStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'insurance_plan_id' => ['required', 'integer', 'exists:insurance_plans,id'],
            'quote_id' => ['nullable', 'integer', 'exists:insurance_quotes,id'],
        ];
    }
}