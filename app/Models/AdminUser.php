<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class AdminUser extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'admin_user_roles')
            ->withPivot('insurance_company_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->roles()->where('roles.name', 'super_admin')->exists();
    }

    public function hasPermission(string $permission, ?int $companyId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->roles()
            ->wherePivotNull('insurance_company_id')
            ->orWherePivot('insurance_company_id', $companyId)
            ->whereHas('permissions', fn ($q) => $q->where('permissions.name', $permission))
            ->exists();
    }

    public function accessibleCompanyIds(): array
    {
        if ($this->isSuperAdmin()) {
            return InsuranceCompany::query()->pluck('id')->all();
        }

        return $this->roles()
            ->withPivot('insurance_company_id')
            ->get()
            ->pluck('pivot.insurance_company_id')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function canAccessCompany(?int $companyId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        if ($companyId === null) {
            return false;
        }

        return in_array($companyId, $this->accessibleCompanyIds(), true);
    }

    public function companies()
    {
        return $this->belongsToMany(InsuranceCompany::class, 'insurance_company_admins');
    }
}