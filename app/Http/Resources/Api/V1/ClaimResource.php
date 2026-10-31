<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClaimResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'claim_number' => $this->claim_number,
            'policy_id' => $this->policy_id,
            'user_id' => $this->user_id,
            'insurance_company_id' => $this->insurance_company_id,
            'status' => $this->status,
            'incident_at' => $this->incident_at?->toIso8601String(),
            'incident_location' => $this->incident_location,
            'description' => $this->description,
            'requested_amount' => $this->requested_amount,
            'approved_amount' => $this->approved_amount,
            'review_note' => $this->review_note,
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'company' => $this->whenLoaded('company', fn () => [
                'id' => $this->company->id,
                'name_ar' => $this->company->name_ar,
                'name_en' => $this->company->name_en,
                'logo_url' => $this->company->logo_url,
            ]),
            'customer' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'phone' => $this->user->phone,
                'email' => $this->user->email,
            ]),
            'policy' => $this->whenLoaded('policy', fn () => [
                'id' => $this->policy->id,
                'policy_number' => $this->policy->policy_number,
                'serial_number' => $this->policy->serial_number,
                'status' => $this->policy->computedStatus(),
                'starts_at' => $this->policy->starts_at?->toIso8601String(),
                'expires_at' => $this->policy->expires_at?->toIso8601String(),
                'price' => (float) $this->policy->price,
                'currency' => $this->policy->currency,
                'vehicle' => $this->policy->vehicle ? [
                    'id' => $this->policy->vehicle->id,
                    'make' => $this->policy->vehicle->make,
                    'model' => $this->policy->vehicle->model,
                    'year' => $this->policy->vehicle->year,
                    'plate_number' => $this->policy->vehicle->plate_number,
                ] : null,
            ]),
            'reviewer' => $this->whenLoaded('reviewer', fn () => [
                'id' => $this->reviewer->id,
                'name' => $this->reviewer->name,
            ]),
            'documents' => ClaimDocumentResource::collection($this->whenLoaded('documents')),
        ];
    }
}
