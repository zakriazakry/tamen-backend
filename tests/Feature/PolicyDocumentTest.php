<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\InsuranceCompany;
use App\Models\InsurancePlan;
use App\Models\InsuranceProduct;
use App\Models\InsuranceRequest;
use App\Models\Policy;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PolicyDocumentService;
use App\Services\PolicyIssuanceService;
use App\Services\SerialGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PolicyDocumentTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private InsurancePlan $plan;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $company = InsuranceCompany::query()->create([
            'code' => 'TEST', 'name_ar' => 'شركة اختبار', 'status' => 'active',
            'policy_prefix' => 'TST', 'serial_prefix' => 'TST',
        ]);

        $product = InsuranceProduct::query()->create([
            'insurance_company_id' => $company->id, 'code' => 'VEH',
            'name_ar' => 'تأمين مركبات', 'category' => 'vehicle', 'status' => 'active',
        ]);

        $this->plan = InsurancePlan::query()->create([
            'insurance_product_id' => $product->id, 'code' => '12M', 'name_ar' => 'سنة',
            'duration_months' => 12, 'base_price' => 1000, 'currency' => 'LYD',
        ]);

        $this->customer = User::query()->create([
            'name' => 'عميل تجريبي', 'phone' => '0911111111',
            'national_id' => '119900000001', 'password' => 'secret123', 'status' => 'active',
        ]);
        // Issuance is wallet-backed, so fund the customer before any policy.
        $this->customer->wallet = 100000;
        $this->customer->save();

        $this->vehicle = Vehicle::query()->create([
            'owner_id' => $this->customer->id, 'make' => 'Toyota', 'model' => 'Corolla',
            'year' => 2020, 'color' => 'أبيض', 'plate_number' => 'TEST-1',
            'vin' => 'TESTVIN0000000001', 'vehicle_type' => 'sedan', 'status' => 'active',
        ]);

        $this->product = $product;
    }

    private InsuranceProduct $product;

    public function test_issuing_a_policy_creates_its_pdf_document(): void
    {
        $policy = app(PolicyIssuanceService::class)->issueDirect(
            $this->customer,
            $this->vehicle,
            $this->plan,
            $this->product,
        );

        $this->assertNotNull($policy->pdf_path, 'pdf_path should be populated on issuance');
        $this->assertTrue(Storage::disk('public')->exists($policy->pdf_path));
        $this->assertStringStartsWith('%PDF', (string) Storage::disk('public')->get($policy->pdf_path));
        $this->assertStringContainsString('/storage/'.$policy->pdf_path, (string) $policy->pdf_url);
    }

    public function test_owner_can_download_and_inline_preview_the_document(): void
    {
        $policy = app(PolicyIssuanceService::class)->issueDirect(
            $this->customer, $this->vehicle, $this->plan, $this->product,
        );

        Sanctum::actingAs($this->customer, ['*'], 'customer');

        $this->get("/api/v1/customer/policies/{$policy->id}/document")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get("/api/v1/customer/policies/{$policy->id}/document?inline=1")
            ->assertOk()
            ->assertHeader('content-disposition', 'inline; filename="policy-'.$policy->serial_number.'.pdf"');
    }

    public function test_document_is_regenerated_when_the_file_is_missing(): void
    {
        $policy = app(PolicyIssuanceService::class)->issueDirect(
            $this->customer, $this->vehicle, $this->plan, $this->product,
        );

        Storage::disk('public')->delete($policy->pdf_path);

        Sanctum::actingAs($this->customer, ['*'], 'customer');

        $this->get("/api/v1/customer/policies/{$policy->id}/document")->assertOk();

        $this->assertTrue(Storage::disk('public')->exists($policy->fresh()->pdf_path));
    }

    public function test_stranger_cannot_download_another_customers_document(): void
    {
        $policy = app(PolicyIssuanceService::class)->issueDirect(
            $this->customer, $this->vehicle, $this->plan, $this->product,
        );

        $stranger = User::query()->create([
            'name' => 'غريب', 'phone' => '0922222222',
            'national_id' => '119900000002', 'password' => 'secret123', 'status' => 'active',
        ]);

        Sanctum::actingAs($stranger, ['*'], 'customer');

        $this->get("/api/v1/customer/policies/{$policy->id}/document")->assertStatus(404);
    }

    public function test_admin_can_download_any_document(): void
    {
        $policy = app(PolicyIssuanceService::class)->issueDirect(
            $this->customer, $this->vehicle, $this->plan, $this->product,
        );

        $role = Role::query()->create([
            'name' => 'super_admin', 'label_ar' => 'مدير النظام', 'scope' => Role::SCOPE_SYSTEM,
        ]);
        $admin = AdminUser::query()->create([
            'name' => 'مدير', 'email' => 'root@test.ly', 'password' => 'secret123', 'is_active' => true,
        ]);
        DB::table('admin_user_roles')->insert([
            'admin_user_id' => $admin->id, 'role_id' => $role->id,
            'insurance_company_id' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        Sanctum::actingAs($admin, ['*'], 'admin');

        $this->get("/api/v1/admin/policies/{$policy->id}/document")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_backfill_command_generates_missing_documents(): void
    {
        $policy = app(PolicyIssuanceService::class)->issueDirect(
            $this->customer, $this->vehicle, $this->plan, $this->product,
        );

        Storage::disk('public')->delete($policy->pdf_path);
        Policy::query()->whereKey($policy->id)->update(['pdf_path' => null]);

        $this->artisan('policies:documents')->assertSuccessful();

        $this->assertNotNull($policy->fresh()->pdf_path);
        $this->assertTrue(Storage::disk('public')->exists($policy->fresh()->pdf_path));
    }

    public function test_backfill_command_repairs_a_file_deleted_from_storage(): void
    {
        $policy = app(PolicyIssuanceService::class)->issueDirect(
            $this->customer, $this->vehicle, $this->plan, $this->product,
        );

        // The path is still recorded, only the file is gone — e.g. after a wipe.
        Storage::disk('public')->delete($policy->pdf_path);

        $this->assertNotNull($policy->fresh()->pdf_path);
        $this->assertFalse(Storage::disk('public')->exists($policy->pdf_path));

        $this->artisan('policies:documents')->assertSuccessful();

        $this->assertTrue(Storage::disk('public')->exists($policy->fresh()->pdf_path));
    }

    public function test_service_can_render_binary_without_touching_storage(): void
    {
        $policy = app(PolicyIssuanceService::class)->issueDirect(
            $this->customer, $this->vehicle, $this->plan, $this->product,
        );

        $binary = app(PolicyDocumentService::class)->binary($policy);

        $this->assertStringStartsWith('%PDF', $binary);
        $this->assertGreaterThan(1000, strlen($binary));
    }

    public function test_customer_requests_list_exposes_the_issued_policy_and_its_pdf(): void
    {
        $request = InsuranceRequest::query()->create([
            'request_number' => SerialGenerator::requestNumber(),
            'user_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'insurance_company_id' => $this->product->insurance_company_id,
            'insurance_product_id' => $this->product->id,
            'insurance_plan_id' => $this->plan->id,
            'status' => 'approved',
            'submitted_at' => now(),
        ]);

        $admin = AdminUser::query()->create([
            'name' => 'مدير', 'email' => 'issuer@test.ly', 'password' => 'secret123', 'is_active' => true,
        ]);
        Role::query()->create(['name' => 'super_admin', 'label_ar' => 'مدير النظام', 'scope' => Role::SCOPE_SYSTEM]);

        $policy = app(PolicyIssuanceService::class)->issueFromRequest($request, $admin);

        Sanctum::actingAs($this->customer, ['*'], 'customer');

        $response = $this->getJson('/api/v1/customer/insurance-requests')->assertOk();

        $response->assertJsonPath('data.0.status', 'issued')
            ->assertJsonPath('data.0.policy.id', $policy->id)
            ->assertJsonPath('data.0.policy.serial_number', $policy->serial_number);

        $this->assertStringContainsString(
            '/storage/'.$policy->pdf_path,
            (string) $response->json('data.0.policy.pdf_url'),
        );
    }
}
