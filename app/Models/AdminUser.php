<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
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

    /** Roles + permissions loaded once per request, keyed by role id. */
    private ?Collection $assignedRoles = null;

    /** @var array<int>|null */
    private ?array $companyIdCache = null;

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

    public function companies()
    {
        return $this->belongsToMany(InsuranceCompany::class, 'insurance_company_admins');
    }

    // -----------------------------------------------------------------
    // Scope resolution
    // -----------------------------------------------------------------

    /**
     * The super admin role only counts when it is attached globally
     * (insurance_company_id = null), never when scoped to a company.
     */
    public function isSuperAdmin(): bool
    {
        return $this->assignedRoles()->contains(
            fn (Role $role) => $role->name === Role::SUPER_ADMIN
                && $role->pivot?->insurance_company_id === null
        );
    }

    /**
     * Platform-level admin: the super admin role always qualifies, otherwise
     * the admin needs at least one system-scoped role attached globally.
     * Company staff can never satisfy this, no matter which permissions their
     * roles carry.
     */
    public function isSystemAdmin(): bool
    {
        return $this->isSuperAdmin() || $this->assignedRoles()->contains(
            fn (Role $role) => $role->scope === Role::SCOPE_SYSTEM
                && $role->pivot?->insurance_company_id === null
        );
    }

    public function isCompanyStaff(): bool
    {
        return ! $this->isSystemAdmin();
    }

    public function scope(): string
    {
        return $this->isSystemAdmin() ? Role::SCOPE_SYSTEM : Role::SCOPE_COMPANY;
    }

    // -----------------------------------------------------------------
    // Permissions
    // -----------------------------------------------------------------

    /**
     * @return array<string, string> permission name => scope
     */
    public function permissionMap(): array
    {
        $map = [];

        foreach ($this->assignedRoles() as $role) {
            foreach ($role->permissions as $permission) {
                $map[$permission->name] = $permission->scope;
            }
        }

        return $map;
    }

    public function hasPermission(string $permission, ?int $companyId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $scope = Permission::scopeOf($permission);

        if ($scope === null) {
            return false;
        }

        // System capabilities require a platform role that actually grants them.
        if ($scope === Permission::SCOPE_SYSTEM) {
            return $this->isSystemAdmin() && array_key_exists($permission, $this->permissionMap());
        }

        // Company capabilities require the company role to grant them, and a
        // company the admin can reach. A null $companyId means "list routes" —
        // the controller narrows the query with accessibleCompanyIds().
        if (! array_key_exists($permission, $this->permissionMap())) {
            return false;
        }

        if ($companyId === null) {
            return $this->accessibleCompanyIds() !== [];
        }

        return $this->canAccessCompany($companyId);
    }

    /**
     * @param  string|array<int, string>  $permission
     */
    public function hasAnyPermission($permission): bool
    {
        foreach ((array) $permission as $single) {
            if ($this->hasPermission($single)) {
                return true;
            }
        }

        return false;
    }

    public function hasSystemPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! $this->isSystemAdmin()) {
            return false;
        }

        return (Permission::scopeOf($permission) === Permission::SCOPE_SYSTEM)
            && array_key_exists($permission, $this->permissionMap());
    }

    public function hasCompanyPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return (Permission::scopeOf($permission) === Permission::SCOPE_COMPANY)
            && array_key_exists($permission, $this->permissionMap())
            && $this->accessibleCompanyIds() !== [];
    }

    // -----------------------------------------------------------------
    // Company access
    // -----------------------------------------------------------------

    /**
     * Companies reachable through a role pivot or the company-admins table.
     *
     * @return array<int>
     */
    public function accessibleCompanyIds(): array
    {
        if ($this->companyIdCache !== null) {
            return $this->companyIdCache;
        }

        if ($this->isSystemAdmin()) {
            return $this->companyIdCache = InsuranceCompany::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $fromRoles = $this->assignedRoles()
            ->map(fn (Role $role) => $role->pivot?->insurance_company_id)
            ->filter()
            ->map(fn ($id) => (int) $id);

        $fromPivots = $this->companies()->pluck('insurance_companies.id')->map(fn ($id) => (int) $id);

        return $this->companyIdCache = $fromRoles->merge($fromPivots)->unique()->values()->all();
    }

    public function canAccessCompany(?int $companyId): bool
    {
        if ($this->isSystemAdmin()) {
            return true;
        }

        if ($companyId === null) {
            return false;
        }

        return in_array((int) $companyId, $this->accessibleCompanyIds(), true);
    }

    // -----------------------------------------------------------------

    /**
     * Roles (with their permissions) attached to this admin, memoised.
     *
     * @return Collection<int, Role>
     */
    private function assignedRoles(): Collection
    {
        if ($this->assignedRoles === null) {
            $this->assignedRoles = $this->roles()->with('permissions')->get()->keyBy('id');
        }

        return $this->assignedRoles;
    }
}
