<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanPricingRule extends Model
{
    protected $fillable = [
        'insurance_plan_id',
        'name',
        'rule_type',
        'condition_key',
        'operator',
        'condition_value',
        'adjustment_value',
        'priority',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'condition_value' => 'array',
            'adjustment_value' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function plan()
    {
        return $this->belongsTo(InsurancePlan::class, 'insurance_plan_id');
    }
}