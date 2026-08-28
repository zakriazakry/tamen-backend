<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsuranceCompanyBranch extends Model
{
    protected $fillable = [
        'insurance_company_id',
        'name',
        'code',
        'city',
        'address',
        'phone',
        'email',
        'latitude',
        'longitude',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function company()
    {
        return $this->belongsTo(InsuranceCompany::class, 'insurance_company_id');
    }
}