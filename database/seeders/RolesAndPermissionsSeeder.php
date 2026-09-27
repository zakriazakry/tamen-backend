<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Rebuilds the permission matrix and roles from Permission::CATALOG /
 * Role::CATALOG, so the two scopes can never drift apart.
 *
 * Platform roles (scope = system) may only carry system permissions, and
 * company roles (scope = company) may only carry company permissions.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    /** @var array<string, array<int, string>> role name => permission names */
    private const ROLE_PERMISSIONS = [
        // ------------------------------------------------- النظام
        'super_admin' => ['*'],

        'system_admin' => [
            'system.dashboard.view',
            'system.companies.view',
            'system.companies.manage',
            'system.staff.manage',
            'system.plans.view',
            'system.plans.manage',
            'system.officers.view',
            'system.officers.manage',
            'system.roles.manage',
            'system.settings.view',
            'system.settings.manage',
            'system.reports.view',
            'system.audit.view',
            'system.customers.view',
            'system.customers.manage',
            'system.vehicles.view',
            'system.billing.view',
            'system.billing.refund',
        ],

        'system_support' => [
            'system.dashboard.view',
            'system.companies.view',
            'system.plans.view',
            'system.customers.view',
            'system.vehicles.view',
            'system.officers.view',
            'system.settings.view',
        ],

        'system_auditor' => [
            'system.dashboard.view',
            'system.companies.view',
            'system.plans.view',
            'system.reports.view',
            'system.audit.view',
            'system.billing.view',
            'system.customers.view',
            'system.vehicles.view',
        ],

        // ------------------------------------------------- الشركة
        'company_owner' => ['*company'],

        'company_admin' => [
            'company.profile.view',
            'company.profile.manage',
            'company.branches.view',
            'company.branches.manage',
            'company.staff.view',
            'company.staff.manage',
            'company.plans.view',
            'company.plans.manage',
            'company.requests.view',
            'company.requests.review',
            'company.policies.view',
            'company.policies.issue',
            'company.policies.revoke',
            'company.claims.view',
            'company.claims.manage',
            'company.billing.view',
            'company.billing.refund',
            'company.reports.view',
            'company.customers.view',
            'company.vehicles.view',
        ],

        'company_operations' => [
            'company.profile.view',
            'company.branches.view',
            'company.branches.manage',
            'company.staff.view',
            'company.plans.view',
            'company.plans.manage',
            'company.requests.view',
            'company.requests.review',
            'company.policies.view',
            'company.policies.issue',
            'company.claims.view',
            'company.claims.manage',
            'company.billing.view',
            'company.reports.view',
            'company.customers.view',
            'company.vehicles.view',
        ],

        'company_policies' => [
            'company.profile.view',
            'company.plans.view',
            'company.requests.view',
            'company.requests.review',
            'company.policies.view',
            'company.policies.issue',
            'company.policies.revoke',
            'company.customers.view',
            'company.vehicles.view',
        ],

        'company_finance' => [
            'company.profile.view',
            'company.policies.view',
            'company.billing.view',
            'company.billing.refund',
            'company.reports.view',
        ],

        'company_claims' => [
            'company.profile.view',
            'company.plans.view',
            'company.policies.view',
            'company.claims.view',
            'company.claims.manage',
            'company.customers.view',
        ],

        'company_viewer' => [
            'company.profile.view',
            'company.branches.view',
            'company.staff.view',
            'company.plans.view',
            'company.policies.view',
            'company.claims.view',
            'company.reports.view',
        ],
    ];

    public function run(): void
    {
        $this->syncPermissions();
        $this->syncRoles();
        $this->printMatrix();
    }

    private function syncPermissions(): void
    {
        foreach (Permission::CATALOG as $name => [$label, $scope]) {
            Permission::updateOrCreate(['name' => $name], ['label_ar' => $label, 'scope' => $scope]);
        }

        Permission::query()->whereNotIn('name', array_keys(Permission::CATALOG))->delete();
    }

    private function syncRoles(): void
    {
        $permissions = Permission::all()->keyBy('name');

        foreach (Role::CATALOG as $name => [$label, $scope]) {
            $role = Role::updateOrCreate(['name' => $name], ['label_ar' => $label, 'scope' => $scope]);

            $wanted = $this->resolvePermissions(self::ROLE_PERMISSIONS[$name] ?? [], $scope, $permissions);

            $role->permissions()->sync($wanted->pluck('id')->all());
        }

        Role::query()->whereNotIn('name', array_keys(Role::CATALOG))->delete();
    }

    /**
     * Expands the '*' and '*company' shorthands and drops any permission whose
     * scope does not match the role's scope, so a company role can never hold a
     * system capability by accident.
     *
     * @param  array<int, string>  $names
     * @param  Collection<string, Permission>  $permissions
     * @return Collection<int, Permission>
     */
    private function resolvePermissions(array $names, string $roleScope, $permissions)
    {
        $expanded = [];

        foreach ($names as $name) {
            if ($name === '*') {
                $expanded = array_merge($expanded, array_keys(Permission::CATALOG));

                continue;
            }

            if ($name === '*company') {
                $expanded = array_merge($expanded, Permission::scopeCompany());

                continue;
            }

            $expanded[] = $name;
        }

        return collect($permissions)
            ->only(array_values(array_unique($expanded)))
            ->filter(fn (Permission $permission) => $permission->scope === $roleScope)
            ->values();
    }

    private function printMatrix(): void
    {
        $command = $this->command;

        if (! $command) {
            return;
        }

        $command->newLine();
        $command->info('=========== مصفوفة الصلاحيات ===========');

        foreach ([Role::SCOPE_SYSTEM, Role::SCOPE_COMPANY] as $scope) {
            $isSystem = $scope === Role::SCOPE_SYSTEM;
            $names = Permission::namesFor($scope);

            $command->newLine();
            $command->info($isSystem ? '── صلاحيات النظام ──' : '── صلاحيات الشركة ──');
            $command->line('   الصلاحيات ('.count($names).'):');
            $command->line('   '.implode(', ', $names));
            $command->newLine();

            foreach (Role::where('scope', $scope)->orderBy('name')->get() as $role) {
                $granted = $role->permissions->pluck('name');

                $summary = $granted->count() === count($names)
                    ? 'كل صلاحيات '.($isSystem ? 'النظام' : 'الشركة')
                    : ($granted->isEmpty() ? '—' : $granted->implode(', '));

                $command->line('   • '.$role->label_ar.' ('.$role->name.') => '.$summary);
            }
        }

        $command->info('=========================================');
        $command->newLine();
    }
}
