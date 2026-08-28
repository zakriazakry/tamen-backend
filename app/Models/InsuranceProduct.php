<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsuranceProduct extends Model
{
    protected $fillable = [
        'insurance_company_id',
        'code',
        'name_ar',
        'name_en',
        'description',
        'category',
        'status',
        'requires_manual_review',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'requires_manual_review' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function company()
    {
        return $this->belongsTo(InsuranceCompany::class, 'insurance_company_id');
    }

    public function plans()
    {
        return $this->hasMany(InsurancePlan::class);
    }

    public function activePlans()
    {
        return $this->plans()->where('is_active', true)->orderBy('display_order');
    }

    public function requirements()
    {
        return $this->hasMany(ProductDocumentRequirement::class);
    }

    public function activeRequirements()
    {
        return $this->requirements()->where('is_active', true)->orderBy('display_order');
    }
}