<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['companies.view', 'عرض الشركات'],
            ['companies.manage', 'إدارة الشركات'],
            ['plans.view', 'عرض المنتجات والخطط'],
            ['plans.manage', 'إدارة المنتجات والخطط'],
            ['policies.issue', 'إصدار الوثائق'],
            ['policies.revoke', 'إبطال الوثائق'],
            ['payments.view', 'عرض المدفوعات'],
            ['payments.refund', 'استرجاع المدفوعات'],
            ['claims.manage', 'إدارة طلبات التأمين والمطالبات'],
            ['claims.view', 'عرض المطالبات'],
            ['officers.manage', 'إدارة الضباط'],
            ['reports.view', 'عرض التقارير'],
            ['settings.manage', 'إدارة إعدادات النظام'],
        ];

        foreach ($permissions as [$name, $label]) {
            Permission::updateOrCreate(['name' => $name], ['label_ar' => $label]);
        }

        $all = Permission::pluck('name')->all();

        $roles = [
            ['super_admin', 'مدير النظام', $all],
            ['company_owner', 'مالك شركة', $all],
            ['company_admin', 'مدير شركة', $all],
            ['operations', 'عمليات', ['companies.view', 'plans.view', 'plans.manage', 'policies.issue', 'claims.manage', 'payments.view']],
            ['policy_officer', 'موظف وثائق', ['companies.view', 'plans.view', 'policies.issue', 'claims.manage']],
            ['finance', 'مالية', ['companies.view', 'payments.view', 'payments.refund', 'reports.view']],
            ['claims_officer', 'موظف مطالبات', ['companies.view', 'plans.view', 'claims.manage', 'reports.view']],
            ['viewer', 'مشاهد', ['companies.view', 'plans.view', 'reports.view']],
        ];

        foreach ($roles as [$name, $label, $perms]) {
            $role = Role::updateOrCreate(['name' => $name], ['label_ar' => $label]);
            $role->permissions()->sync(Permission::whereIn('name', $perms)->pluck('id'));
        }
    }
}
