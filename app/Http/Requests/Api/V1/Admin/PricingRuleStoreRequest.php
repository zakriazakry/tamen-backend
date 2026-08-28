<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PricingRuleStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'rule_type' => ['required', 'string', 'in:fixed_adjustment,percentage,multiplier'],
            'condition_key' => ['required', 'string', 'in:vehicle_type,vehicle_year,vehicle_make'],
            'operator' => ['required', 'string', 'in:in,not_in,eq,neq,gt,gte,lt,lte'],
            'condition_value' => ['nullable'],
            'adjustment_value' => ['required', 'numeric'],
            'priority' => ['sometimes', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}