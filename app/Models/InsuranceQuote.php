<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsuranceQuote extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'vehicle_id',
        'insurance_company_id',
        'insurance_product_id',
        'insurance_plan_id',
        'base_amount',
        'adjustments_amount',
        'fees_amount',
        'tax_amount',
        'total_amount',
        'currency',
        'pricing_snapshot',
        'expires_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'base_amount' => 'float',
            'adjustments_amount' => 'float',
            'fees_amount' => 'float',
            'tax_amount' => 'float',
            'total_amount' => 'float',
            'pricing_snapshot' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function company()
    {
        return $this->belongsTo(InsuranceCompany::class, 'insurance_company_id');
    }

    public function product()
    {
        return $this->belongsTo(InsuranceProduct::class, 'insurance_product_id');
    }

    public function plan()
    {
        return $this->belongsTo(InsurancePlan::class, 'insurance_plan_id');
    }
}