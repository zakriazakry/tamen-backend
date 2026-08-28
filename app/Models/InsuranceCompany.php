<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InsuranceCompany extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'legal_name',
        'logo_path',
        'phone',
        'email',
        'website',
        'address',
        'status',
        'policy_prefix',
        'serial_prefix',
        'auto_issue_enabled',
        'settings',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'auto_issue_enabled' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function branches()
    {
        return $this->hasMany(InsuranceCompanyBranch::class);
    }

    public function products()
    {
        return $this->hasMany(InsuranceProduct::class);
    }

    public function activeProducts()
    {
        return $this->products()->where('status', 'active');
    }

    public function plans()
    {
        return $this->hasManyThrough(InsurancePlan::class, InsuranceProduct::class);
    }

    public function adminUsers()
    {
        return $this->belongsToMany(AdminUser::class, 'insurance_company_admins');
    }

    public function policies()
    {
        return $this->hasMany(Policy::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return asset('storage/'.$this->logo_path);
    }
}