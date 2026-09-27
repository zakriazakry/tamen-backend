<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    /** Platform-level role. Only these may be assigned with a NULL company id. */
    public const SCOPE_SYSTEM = 'system';

    /** Insurance-company role. Always assigned against a specific company. */
    public const SCOPE_COMPANY = 'company';

    public const SUPER_ADMIN = 'super_admin';

    /**
     * role name => [label_ar, scope]. Mirrors Permission::CATALOG scopes and is
     * the authoritative role list; anything else is removed on migrate.
     */
    public const CATALOG = [
        'super_admin' => ['مدير النظام', self::SCOPE_SYSTEM],
        'system_admin' => ['مدير المنصة', self::SCOPE_SYSTEM],
        'system_support' => ['دعم فني', self::SCOPE_SYSTEM],
        'system_auditor' => ['مدقق', self::SCOPE_SYSTEM],

        'company_owner' => ['مالك الشركة', self::SCOPE_COMPANY],
        'company_admin' => ['مدير الشركة', self::SCOPE_COMPANY],
        'company_operations' => ['عمليات', self::SCOPE_COMPANY],
        'company_policies' => ['موظف وثائق', self::SCOPE_COMPANY],
        'company_finance' => ['مالية', self::SCOPE_COMPANY],
        'company_claims' => ['موظف مطالبات', self::SCOPE_COMPANY],
        'company_viewer' => ['مشاهد', self::SCOPE_COMPANY],
    ];

    protected $fillable = ['name', 'label_ar', 'scope'];

    protected function casts(): array
    {
        return ['scope' => 'string'];
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    public function adminUsers()
    {
        return $this->belongsToMany(AdminUser::class, 'admin_user_roles');
    }

    public function isSystemScope(): bool
    {
        return $this->scope === self::SCOPE_SYSTEM;
    }

    public function isCompanyScope(): bool
    {
        return $this->scope === self::SCOPE_COMPANY;
    }
}
