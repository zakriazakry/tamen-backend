<?php

namespace App\Http\Requests\Api\V1\Customer;

use Illuminate\Foundation\Http\FormRequest;

class ClaimStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'policy_id' => ['required', 'integer', 'exists:policies,id'],
            'incident_at' => ['required', 'date', 'before_or_equal:now'],
            'incident_location' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'requested_amount' => ['nullable', 'numeric', 'min:0'],
            'documents' => ['nullable', 'array'],
            'documents.*.type' => ['required_with:documents', 'string', 'max:50'],
            'documents.*.file' => ['required_with:documents', 'file', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'policy_id.required' => 'يجب اختيار الوثيقة المرتبطة بالمطالبة',
            'incident_at.required' => 'تاريخ الحادث مطلوب',
            'incident_at.before_or_equal' => 'تاريخ الحادث يجب أن يكون في الماضي',
            'description.required' => 'وصف الحادث مطلوب',
        ];
    }
}
