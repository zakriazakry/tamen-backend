<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'user_id' => $this->user_id,
            'vehicle_id' => $this->vehicle_id,
            'insurance_company_id' => $this->insurance_company_id,
            'insurance_product_id' => $this->insurance_product_id,
            'insurance_plan_id' => $this->insurance_plan_id,
            'base_amount' => (float) $this->base_amount,
            'adjustments_amount' => (float) $this->adjustments_amount,
            'fees_amount' => (float) $this->fees_amount,
            'tax_amount' => (float) $this->tax_amount,
            'total_amount' => (float) $this->total_amount,
            'currency' => $this->currency,
            'pricing_snapshot' => $this->pricing_snapshot,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'status' => $this->status,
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
            ]),
            'vehicle' => $this->whenLoaded('vehicle', fn () => [
                'id' => $this->vehicle->id,
                'make' => $this->vehicle->make,
                'model' => $this->vehicle->model,
                'year' => $this->vehicle->year,
                'plate_number' => $this->vehicle->plate_number,
            ]),
        ];
    }
}