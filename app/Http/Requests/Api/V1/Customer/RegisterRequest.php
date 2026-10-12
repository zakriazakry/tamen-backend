<?php

namespace App\Http\Requests\Api\V1\Customer;

use App\Rules\LibyanNationalIdRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^09[0-9]{8}$/', 'unique:users,phone'],
            'national_id' => ['required', 'string', new LibyanNationalIdRule, 'unique:users,national_id'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            'national_id.required' => 'الرقم الوطني مطلوب.',
            'national_id.string' => 'الرقم الوطني يجب أن يكون نصًا.',
            'national_id.unique' => 'الرقم الوطني مسجّل مسبقًا.',
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'البريد الإلكتروني غير صحيح.',
            'email.unique' => 'البريد الإلكتروني مسجّل مسبقًا.',
        ];
    }
}
