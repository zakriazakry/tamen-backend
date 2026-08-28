<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'insurance_company_id' => $this->insurance_company_id,
            'code' => $this->code,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'description' => $this->description,
            'category' => $this->category,
            'status' => $this->status,
            'requires_manual_review' => (bool) $this->requires_manual_review,
            'settings' => $this->settings,
            'created_at' => $this->created_at?->toIso8601String(),
            'plans_count' => $this->whenCounted('plans'),
            'company' => $this->whenLoaded('company', fn () => [
                'id' => $this->company->id,
                'name_ar' => $this->company->name_ar,
            ]),
        ];
    }
}