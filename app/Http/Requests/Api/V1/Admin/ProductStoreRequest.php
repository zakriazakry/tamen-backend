<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProductStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30'],
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['sometimes', 'string', 'in:vehicle,third_party,comprehensive,other'],
            'status' => ['sometimes', 'string', 'in:active,inactive'],
            'requires_manual_review' => ['sometimes', 'boolean'],
            'settings' => ['nullable', 'array'],
        ];
    }
}