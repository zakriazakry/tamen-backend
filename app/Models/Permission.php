<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    /** Grants are only honoured for admins holding a system-scoped role. */
    public const SCOPE_SYSTEM = 'system';

    /** Grants are only honoured for admins holding a company-scoped role. */
    public const SCOPE_COMPANY = 'company';

    /**
     * The authoritative permission matrix: name => [label_ar, scope].
     *
     * Anything not listed here is treated as legacy and removed by the
     * add_scope_to_roles_and_permissions migration.
     */
    public const CATALOG = [
        // -------------------------------------------------- النظام
        'system.dashboard.view' => ['عرض لوحة التحكم', self::SCOPE_SYSTEM],
        'system.companies.view' => ['عرض شركات التأمين', self::SCOPE_SYSTEM],
        'system.companies.manage' => ['إنشاء وتعديل وحذف شركات التأمين', self::SCOPE_SYSTEM],
        'system.staff.manage' => ['إدارة موظفي الشركات', self::SCOPE_SYSTEM],
        'system.plans.view' => ['عرض أي منتجات وخطط', self::SCOPE_SYSTEM],
        'system.plans.manage' => ['إدارة أي منتجات وخطط', self::SCOPE_SYSTEM],
        'system.officers.view' => ['عرض الضباط', self::SCOPE_SYSTEM],
        'system.officers.manage' => ['إدارة الضباط', self::SCOPE_SYSTEM],
        'system.roles.manage' => ['إدارة الأدوار والصلاحيات', self::SCOPE_SYSTEM],
        'system.settings.view' => ['عرض إعدادات النظام', self::SCOPE_SYSTEM],
        'system.settings.manage' => ['تعديل إعدادات النظام', self::SCOPE_SYSTEM],
        'system.reports.view' => ['التقارير العامة', self::SCOPE_SYSTEM],
        'system.audit.view' => ['سجل العمليات', self::SCOPE_SYSTEM],
        'system.customers.view' => ['عرض عملاء المنصة', self::SCOPE_SYSTEM],
        'system.customers.manage' => ['تعديل بيانات العملاء', self::SCOPE_SYSTEM],
        'system.vehicles.view' => ['عرض مركبات المنصة', self::SCOPE_SYSTEM],
        'system.billing.view' => ['عرض فواتير كل الشركات', self::SCOPE_SYSTEM],
        'system.billing.refund' => ['استرجاع مدفوعات المنصة', self::SCOPE_SYSTEM],
        'system.wallets.view' => ['عرض المحافظ وكروت التعبئة', self::SCOPE_SYSTEM],
        'system.wallets.manage' => ['إدارة المحافظ وكروت التعبئة', self::SCOPE_SYSTEM],
        'system.wallets.export' => ['تصدير كروت التعبئة', self::SCOPE_SYSTEM],

        // -------------------------------------------------- الشركة
        'company.profile.view' => ['عرض بيانات الشركة', self::SCOPE_COMPANY],
        'company.profile.manage' => ['تعديل بيانات الشركة', self::SCOPE_COMPANY],
        'company.branches.view' => ['عرض الفروع', self::SCOPE_COMPANY],
        'company.branches.manage' => ['إدارة الفروع', self::SCOPE_COMPANY],
        'company.staff.view' => ['عرض موظفي الشركة', self::SCOPE_COMPANY],
        'company.staff.manage' => ['إدارة موظفي الشركة', self::SCOPE_COMPANY],
        'company.plans.view' => ['عرض المنتجات والخطط', self::SCOPE_COMPANY],
        'company.plans.manage' => ['إدارة المنتجات والخطط', self::SCOPE_COMPANY],
        'company.requests.view' => ['عرض طلبات التأمين', self::SCOPE_COMPANY],
        'company.requests.review' => ['مراجعة طلبات التأمين', self::SCOPE_COMPANY],
        'company.policies.view' => ['عرض الوثائق', self::SCOPE_COMPANY],
        'company.policies.issue' => ['إصدار الوثائق', self::SCOPE_COMPANY],
        'company.policies.revoke' => ['إبطال الوثائق', self::SCOPE_COMPANY],
        'company.claims.view' => ['عرض المطالبات', self::SCOPE_COMPANY],
        'company.claims.manage' => ['إدارة المطالبات', self::SCOPE_COMPANY],
        'company.billing.view' => ['عرض فواتير الشركة', self::SCOPE_COMPANY],
        'company.billing.refund' => ['استرجاع مدفوعات الشركة', self::SCOPE_COMPANY],
        'company.reports.view' => ['تقارير الشركة', self::SCOPE_COMPANY],
    ];

    protected $fillable = ['name', 'label_ar', 'scope'];

    protected function casts(): array
    {
        return ['scope' => 'string'];
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_permissions');
    }

    public static function scopeSystem(): array
    {
        return self::namesFor(self::SCOPE_SYSTEM);
    }

    public static function scopeCompany(): array
    {
        return self::namesFor(self::SCOPE_COMPANY);
    }

    public static function namesFor(string $scope): array
    {
        return array_keys(array_filter(self::CATALOG, fn (array $entry) => $entry[1] === $scope));
    }

    /** The scope a permission name belongs to, or null when it is unknown. */
    public static function scopeOf(string $name): ?string
    {
        return self::CATALOG[$name][1] ?? null;
    }
}
