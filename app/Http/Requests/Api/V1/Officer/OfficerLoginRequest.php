<?php

namespace App\Http\Requests\Api\V1\Officer;

use Illuminate\Foundation\Http\FormRequest;

class OfficerLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'service_number' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }
}