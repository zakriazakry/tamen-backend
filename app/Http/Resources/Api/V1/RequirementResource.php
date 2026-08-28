<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RequirementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'insurance_product_id' => $this->insurance_product_id,
            'key' => $this->key,
            'label_ar' => $this->label_ar,
            'label_en' => $this->label_en,
            'file_types' => $this->file_types ?: [],
            'max_size_mb' => (int) $this->max_size_mb,
            'is_required' => (bool) $this->is_required,
            'validation_rules' => $this->validation_rules,
            'display_order' => (int) $this->display_order,
            'is_active' => (bool) $this->is_active,
        ];
    }
}