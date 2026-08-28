<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Policy resource compatible with the Flutter model:
 * legacy snake_case keys + new relational additions without breaking.
 */
class PolicyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $status = $this->computedStatus();

        return [
            'id' => $this->id,
            'policy_number' => $this->policy_number,
            'serial_number' => $this->serial_number,
            'owner_id' => $this->owner_id,
            'vehicle_id' => $this->vehicle_id,
            'status' => $status,
            'coverage_type' => 'vehicle_insurance',
            'starts_at' => $this->starts_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'issued_at' => $this->issued_at?->toIso8601String(),
            'price' => (float) $this->price,
            'currency' => $this->currency,
            'invoice_id' => $this->invoice_id,
            'qr_payload' => $this->qr_payload,
            'pdf_url' => $this->pdf_url,
            'insurance_company' => $this->whenLoaded('company', fn () => [
                'id' => $this->company->id,
                'name_ar' => $this->company->name_ar,
                'name_en' => $this->company->name_en,
                'logo_url' => $this->company->logo_url,
            ]),
            'insurance_product' => $this->whenLoaded('product', fn () => [
                'id' => $this->product->id,
                'name_ar' => $this->product->name_ar,
                'code' => $this->product->code,
            ]),
            'insurance_plan' => $this->whenLoaded('plan', fn () => [
                'id' => $this->plan->id,
                'name_ar' => $this->plan->name_ar,
                'duration_months' => $this->plan->duration_months,
            ]),
        ];
    }
}