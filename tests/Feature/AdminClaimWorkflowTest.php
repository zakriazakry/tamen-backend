<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Claim;
use App\Models\InsuranceCompany;
use App\Models\InsurancePlan;
use App\Models\InsuranceProduct;
use App\Models\Policy;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminClaimWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    private Claim $claim;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeAdmin('super_admin', 'admin@test.ly');
        Sanctum::actingAs($this->admin, ['*'], 'admin');

        $this->claim = $this->makeClaim();
    }

    public function test_admin_can_list_claims_with_pagination_meta(): void
    {
        $response = $this->getJson('/api/v1/admin/claims');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.claim_number', 'CLM-TEST-0001');
    }

    public function test_admin_can_show_a_claim_with_relations(): void
    {
        $this->getJson("/api/v1/admin/claims/{$this->claim->id}")
            ->assertOk()
            ->assertJsonPath('data.customer.name', 'عميل تجريبي')
            ->assertJsonPath('data.company.name_ar', 'شركة اختبار')
            ->assertJsonPath('data.policy.policy_number', 'POL-TEST-1');
    }

    public function test_full_claim_lifecycle_review_approve_pay_close(): void
    {
        $this->postJson("/api/v1/admin/claims/{$this->claim->id}/review")
            ->assertOk()
            ->assertJsonPath('data.status', 'under_review');

        $this->postJson("/api/v1/admin/claims/{$this->claim->id}/approve", [
            'approved_amount' => 750,
            'review_note' => 'تمت المعاينة',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.approved_amount', 750);

        $this->postJson("/api/v1/admin/claims/{$this->claim->id}/pay")
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');

        $this->postJson("/api/v1/admin/claims/{$this->claim->id}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');
    }

    public function test_claim_cannot_be_approved_after_rejection(): void
    {
        $this->postJson("/api/v1/admin/claims/{$this->claim->id}/reject", [
            'review_note' => 'غير مشمول',
        ])->assertOk()->assertJsonPath('data.status', 'rejected');

        $this->postJson("/api/v1/admin/claims/{$this->claim->id}/approve", [
            'approved_amount' => 100,
        ])->assertStatus(422)->assertJsonPath('code', 'INVALID_STATE');
    }

    public function test_reject_requires_a_reason(): void
    {
        $this->postJson("/api/v1/admin/claims/{$this->claim->id}/reject", [])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR');
    }

    public function test_admin_without_permissions_cannot_manage_claims(): void
    {
        $outsider = AdminUser::query()->create([
            'name' => 'مشاهد',
            'email' => 'viewer@test.ly',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        Sanctum::actingAs($outsider, ['*'], 'admin');

        $this->getJson('/api/v1/admin/claims')->assertStatus(403);
        $this->postJson("/api/v1/admin/claims/{$this->claim->id}/pay")->assertStatus(403);
    }

    // -----------------------------------------------------------------

    private function makeAdmin(string $role, string $email): AdminUser
    {
        $roleModel = Role::query()->firstOrCreate(['name' => $role], ['label_ar' => 'مدير النظام']);

        $admin = AdminUser::query()->create([
            'name' => 'مدير النظام',
            'email' => $email,
            'password' => 'secret123',
            'is_active' => true,
        ]);

        DB::table('admin_user_roles')->insert([
            'admin_user_id' => $admin->id,
            'role_id' => $roleModel->id,
            'insurance_company_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $admin;
    }

    private function makeClaim(): Claim
    {
        $company = InsuranceCompany::query()->create([
            'code' => 'TEST',
            'name_ar' => 'شركة اختبار',
            'status' => 'active',
        ]);

        $product = InsuranceProduct::query()->create([
            'insurance_company_id' => $company->id,
            'code' => 'VEH',
            'name_ar' => 'تأمين مركبات',
            'category' => 'vehicle',
            'status' => 'active',
        ]);

        $plan = InsurancePlan::query()->create([
            'insurance_product_id' => $product->id,
            'code' => '12M',
            'name_ar' => 'سنة',
            'duration_months' => 12,
            'base_price' => 1000,
        ]);

        $customer = User::query()->create([
            'name' => 'عميل تجريبي',
            'phone' => '0911111111',
            'national_id' => '119900000001',
            'password' => 'secret123',
            'status' => 'active',
        ]);

        $vehicle = Vehicle::query()->create([
            'owner_id' => $customer->id,
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2020,
            'color' => 'أبيض',
            'plate_number' => 'TEST-1',
            'vehicle_type' => 'sedan',
        ]);

        $policy = Policy::query()->create([
            'policy_number' => 'POL-TEST-1',
            'serial_number' => 'LIC-TEST-1',
            'insurance_company_id' => $company->id,
            'insurance_product_id' => $product->id,
            'insurance_plan_id' => $plan->id,
            'owner_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'status' => 'active',
            'starts_at' => now()->subMonth(),
            'expires_at' => now()->addMonths(11),
            'issued_at' => now()->subMonth(),
            'price' => 1000,
            'currency' => 'LYD',
        ]);

        return Claim::query()->create([
            'claim_number' => 'CLM-TEST-0001',
            'policy_id' => $policy->id,
            'user_id' => $customer->id,
            'insurance_company_id' => $company->id,
            'status' => 'submitted',
            'incident_at' => now()->subDays(5),
            'incident_location' => 'طرابلس',
            'description' => 'حادث تجريبي',
            'requested_amount' => 900,
        ]);
    }
}
