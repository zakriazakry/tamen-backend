<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RequirementStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:60'],
            'label_ar' => ['required', 'string', 'max:255'],
            'label_en' => ['nullable', 'string', 'max:255'],
            'file_types' => ['nullable', 'array'],
            'file_types.*' => ['string'],
            'max_size_mb' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'is_required' => ['sometimes', 'boolean'],
            'validation_rules' => ['nullable', 'array'],
            'display_order' => ['sometimes', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}