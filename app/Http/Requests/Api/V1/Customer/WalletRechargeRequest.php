<?php

namespace App\Http\Requests\Api\V1\Customer;

use Illuminate\Foundation\Http\FormRequest;

class WalletRechargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'digits:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'أدخل رمز التعبئة.',
            'code.digits' => 'رمز التعبئة يجب أن يتكوّن من 10 أرقام بالضبط.',
        ];
    }
}
