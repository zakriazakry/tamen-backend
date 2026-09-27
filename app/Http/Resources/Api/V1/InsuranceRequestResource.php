<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InsuranceRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'request_number' => $this->request_number,
            'user_id' => $this->user_id,
            'vehicle_id' => $this->vehicle_id,
            'insurance_company_id' => $this->insurance_company_id,
            'insurance_product_id' => $this->insurance_product_id,
            'insurance_plan_id' => $this->insurance_plan_id,
            'quote_id' => $this->quote_id,
            'status' => $this->status,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'rejection_reason' => $this->rejection_reason,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->toIso8601String(),
            'company' => $this->whenLoaded('company', fn () => [
                'id' => $this->company->id,
                'name_ar' => $this->company->name_ar,
                'logo_url' => $this->company->logo_url,
            ]),
            'product' => $this->whenLoaded('product', fn () => [
                'id' => $this->product->id,
                'name_ar' => $this->product->name_ar,
                'code' => $this->product->code,
            ]),
            'plan' => $this->whenLoaded('plan', fn () => [
                'id' => $this->plan->id,
                'name_ar' => $this->plan->name_ar,
                'duration_months' => $this->plan->duration_months,
                'price' => (float) $this->plan->base_price,
            ]),
            'vehicle' => $this->whenLoaded('vehicle', fn () => [
                'id' => $this->vehicle->id,
                'make' => $this->vehicle->make,
                'model' => $this->vehicle->model,
                'year' => $this->vehicle->year,
                'plate_number' => $this->vehicle->plate_number,
            ]),
            'documents' => InsuranceRequestDocumentResource::collection($this->whenLoaded('documents')),
            'quote' => $this->whenLoaded('quote', fn () => [
                'id' => $this->quote->id,
                'total_amount' => (float) $this->quote->total_amount,
                'currency' => $this->quote->currency,
            ]),
            // Present once the request has been issued, so clients can open the PDF.
            'policy' => $this->whenLoaded('policy', fn () => $this->policy === null ? null : [
                'id' => $this->policy->id,
                'policy_number' => $this->policy->policy_number,
                'serial_number' => $this->policy->serial_number,
                'status' => $this->policy->computedStatus(),
                'starts_at' => $this->policy->starts_at?->toIso8601String(),
                'expires_at' => $this->policy->expires_at?->toIso8601String(),
                'pdf_url' => $this->policy->pdf_url,
            ]),
        ];
    }
}