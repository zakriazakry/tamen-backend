<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;

class RechargeCardBatchStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $max = max(1, (int) Setting::get('wallet_max_batch_quantity', config('wallet.max_batch_quantity')));

        return [
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,3', 'max:1000000'],
            'quantity' => ['required', 'integer', 'min:1', "max:{$max}"],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'أدخل فئة الكرت.',
            'amount.numeric' => 'فئة الكرت يجب أن تكون رقمًا.',
            'amount.gt' => 'فئة الكرت يجب أن تكون أكبر من صفر.',
            'amount.decimal' => 'فئة الكرت تقبل حتى 3 خانات عشرية.',
            'quantity.required' => 'أدخل عدد الكروت.',
            'quantity.integer' => 'عدد الكروت يجب أن يكون عددًا صحيحًا.',
            'quantity.min' => 'عدد الكروت يجب أن يكون 1 على الأقل.',
            'quantity.max' => 'عدد الكروت تجاوز الحد الأقصى المسموح.',
        ];
    }
}
