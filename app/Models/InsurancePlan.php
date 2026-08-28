<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsurancePlan extends Model
{
    protected $fillable = [
        'insurance_product_id',
        'code',
        'name_ar',
        'name_en',
        'duration_months',
        'base_price',
        'currency',
        'min_vehicle_year',
        'max_vehicle_year',
        'is_active',
        'display_order',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'duration_months' => 'integer',
            'base_price' => 'float',
            'is_active' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function product()
    {
        return $this->belongsTo(InsuranceProduct::class, 'insurance_product_id');
    }

    public function pricingRules()
    {
        return $this->hasMany(PlanPricingRule::class);
    }

    public function activePricingRules()
    {
        return $this->pricingRules()->where('is_active', true)->orderBy('priority');
    }

    public function company()
    {
        return $this->hasOneThrough(
            InsuranceCompany::class,
            InsuranceProduct::class,
            'id',
            'id',
            'insurance_product_id',
            'insurance_company_id'
        );
    }
}