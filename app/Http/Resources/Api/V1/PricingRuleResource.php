<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PricingRuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'insurance_plan_id' => $this->insurance_plan_id,
            'name' => $this->name,
            'rule_type' => $this->rule_type,
            'condition_key' => $this->condition_key,
            'operator' => $this->operator,
            'condition_value' => $this->condition_value,
            'adjustment_value' => (float) $this->adjustment_value,
            'priority' => (int) $this->priority,
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}