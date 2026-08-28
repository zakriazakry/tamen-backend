<?php

namespace App\Http\Requests\Api\V1\Officer;

use Illuminate\Foundation\Http\FormRequest;

class VerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'serial' => ['required', 'string'],
            'method' => ['sometimes', 'string', 'in:serial,qr'],
        ];
    }
}