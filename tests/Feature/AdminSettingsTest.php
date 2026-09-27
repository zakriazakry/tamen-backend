<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = [
            'system.dashboard.view' => 'عرض لوحة التحكم',
            'system.settings.view' => 'عرض الإعدادات',
            'system.settings.manage' => 'إدارة الإعدادات',
        ];

        foreach ($permissions as $name => $label) {
            Permission::query()->create([
                'name' => $name,
                'label_ar' => $label,
                'scope' => Permission::SCOPE_SYSTEM,
            ]);
        }

        $role = Role::query()->create([
            'name' => 'system_admin',
            'label_ar' => 'مدير المنصة',
            'scope' => Role::SCOPE_SYSTEM,
        ]);
        $role->permissions()->attach(Permission::query()->pluck('id'));

        $admin = AdminUser::query()->create([
            'name' => 'مدير المنصة',
            'email' => 'manager@test.ly',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        DB::table('admin_user_roles')->insert([
            'admin_user_id' => $admin->id,
            'role_id' => $role->id,
            'insurance_company_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($admin, ['*'], 'admin');
    }

    public function test_settings_index_returns_canonical_definitions_with_defaults(): void
    {
        $response = $this->getJson('/api/v1/admin/settings')->assertOk();

        $keys = collect($response->json('data.settings'))->pluck('key');

        $this->assertTrue($keys->contains('monthly_target'));
        $this->assertTrue($keys->contains('auto_issue_policies'));
        $this->assertSame(200000, (int) $response->json('data.settings.0.value'));
    }

    public function test_settings_can_be_updated_and_are_typed(): void
    {
        $this->patchJson('/api/v1/admin/settings', [
            'settings' => [
                'monthly_target' => 450000,
                'auto_issue_policies' => false,
                'support_email' => 'help@tamen.ly',
            ],
        ])
            ->assertOk()
            ->assertJsonPath('message', 'تم حفظ الإعدادات');

        $settings = collect($this->getJson('/api/v1/admin/settings')->json('data.settings'))->keyBy('key');

        $this->assertSame(450000, (int) $settings['monthly_target']['value']);
        $this->assertFalse($settings['auto_issue_policies']['value']);
        $this->assertSame('help@tamen.ly', $settings['support_email']['value']);
    }

    public function test_dashboard_overview_returns_the_full_payload_shape(): void
    {
        $this->getJson('/api/v1/admin/dashboard/overview')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'companies_active',
                    'customers',
                    'policies_active',
                    'requests_pending',
                    'claims_open',
                    'total_payments',
                    'monthly_target',
                    'target_progress',
                    'growth' => ['policies', 'requests', 'customers', 'payments', 'verifications'],
                    'top_companies',
                    'recent_requests',
                    'recent_claims',
                ],
            ]);

        $this->getJson('/api/v1/admin/dashboard/charts')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'policies_by_month',
                    'payments_by_month',
                    'requests_by_month',
                    'verifications_by_day',
                    'claims_by_status',
                ],
            ]);
    }
}
