<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Legacy-compatible plan resource for the Flutter app (months/price/description)
 * plus the richer catalog fields.
 */
class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'months' => (int) $this->duration_months,
            'duration_months' => (int) $this->duration_months,
            'price' => (float) $this->base_price,
            'base_price' => (float) $this->base_price,
            'currency' => $this->currency,
            'description' => $this->name_en ?? $this->name_ar,
            'is_active' => (bool) $this->is_active,
            'min_vehicle_year' => $this->min_vehicle_year,
            'max_vehicle_year' => $this->max_vehicle_year,
            'product_id' => $this->insurance_product_id,
            'insurance_product' => $this->whenLoaded('product', fn () => [
                'id' => $this->product->id,
                'code' => $this->product->code,
                'name_ar' => $this->product->name_ar,
            ]),
        ];
    }
}