<?php

namespace Tests\Feature;

use App\Models\InsuranceCompany;
use App\Models\InsurancePlan;
use App\Models\InsuranceProduct;
use App\Models\InsuranceQuote;
use App\Models\Notification;
use App\Models\Officer;
use App\Models\ProductDocumentRequirement;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PolicyIssuanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SystemAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Officer $officer;

    private Vehicle $vehicle;

    private InsurancePlan $plan;

    private InsuranceProduct $product;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->customer = User::create([
            'name' => 'QA Customer', 'phone' => '0911111111', 'national_id' => '119900000001',
            'email' => 'qa@example.test', 'password' => 'TestPass123!', 'status' => 'active',
        ]);
        $this->customer->wallet = '1000';
        $this->customer->save();
        $this->officer = Officer::create([
            'service_number' => 'QA-OFFICER-001', 'name' => 'QA Officer', 'station' => 'QA Station',
            'phone' => '0922222222', 'password' => 'TestPass123!', 'is_active' => true,
        ]);
        $company = InsuranceCompany::create([
            'code' => 'QA', 'name_ar' => 'QA Insurance', 'status' => 'active',
            'policy_prefix' => 'QA', 'serial_prefix' => 'QA', 'auto_issue_enabled' => true,
        ]);
        $this->product = InsuranceProduct::create([
            'insurance_company_id' => $company->id, 'code' => 'QA-VEH', 'name_ar' => 'QA Vehicle',
            'category' => 'vehicle', 'status' => 'active', 'requires_manual_review' => false,
        ]);
        $this->plan = InsurancePlan::create([
            'insurance_product_id' => $this->product->id, 'code' => 'QA-12', 'name_ar' => 'QA Annual',
            'duration_months' => 12, 'base_price' => 100, 'currency' => 'LYD', 'is_active' => true,
        ]);
        $this->vehicle = Vehicle::create([
            'owner_id' => $this->customer->id, 'make' => 'Toyota', 'model' => 'Corolla', 'year' => 2020,
            'color' => 'White', 'plate_number' => 'QA-001', 'vehicle_type' => 'sedan',
        ]);
    }

    private function customer(): void
    {
        Sanctum::actingAs($this->customer, ['customer'], 'customer');
    }

    private function quote(): InsuranceQuote
    {
        $this->customer();
        $id = $this->postJson('/api/v1/customer/quotes', [
            'vehicle_id' => $this->vehicle->id, 'insurance_plan_id' => $this->plan->id,
        ])->assertCreated()->json('data.id');

        return InsuranceQuote::findOrFail($id);
    }

    private function createRequest(?InsuranceQuote $quote = null, array $extra = [])
    {
        return $this->postJson('/api/v1/customer/insurance-requests', array_merge([
            'vehicle_id' => $this->vehicle->id, 'insurance_plan_id' => $this->plan->id,
            'quote_id' => $quote?->id,
        ], $extra));
    }

    public function test_customer_registration_login_and_profile_update(): void
    {
        $this->postJson('/api/v1/customer/auth/register', [
            'name' => 'New QA', 'phone' => '0933333333', 'national_id' => '219950000002',
            'email' => 'newqa@example.test', 'password' => 'TestPass123!',
        ])->assertCreated()->assertJsonStructure(['data' => ['token', 'user']]);
        $this->postJson('/api/v1/customer/auth/login', [
            'phone_or_email' => 'qa@example.test', 'password' => 'TestPass123!',
        ])->assertOk()->assertJsonMissingPath('data.user.password');
        $this->customer();
        $this->patchJson('/api/v1/customer/me', ['name' => 'Updated QA'])->assertOk()->assertJsonPath('data.name', 'Updated QA');
        $this->postJson('/api/v1/customer/auth/login', ['phone_or_email' => 'qa@example.test', 'password' => 'wrong'])->assertUnauthorized();
    }

    public function test_customer_catalog_quote_submission_and_refund_journey(): void
    {
        $quote = $this->quote();
        $this->getJson('/api/v1/customer/insurance-companies')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/customer/insurance-companies/'.$this->product->insurance_company_id.'/products')->assertOk();
        $this->getJson('/api/v1/customer/products/'.$this->product->id.'/plans')->assertOk();
        $id = $this->createRequest($quote)->assertCreated()->json('data.id');
        $this->createRequest()->assertUnprocessable();
        $this->postJson("/api/v1/customer/insurance-requests/$id/submit")->assertOk();
        $this->assertSame('900.000', $this->customer->fresh()->wallet);
        $this->postJson("/api/v1/customer/insurance-requests/$id/submit")->assertUnprocessable();
        $this->postJson("/api/v1/customer/insurance-requests/$id/cancel")->assertOk();
        $this->assertSame('1000.000', $this->customer->fresh()->wallet);
        $this->postJson("/api/v1/customer/insurance-requests/$id/cancel")->assertUnprocessable();
        $this->assertSame('1000.000', $this->customer->fresh()->wallet);
    }

    public function test_required_document_upload_and_submit_journey(): void
    {
        $this->customer();
        $requirement = ProductDocumentRequirement::create([
            'insurance_product_id' => $this->product->id, 'key' => 'registration', 'label_ar' => 'Registration',
            'file_types' => ['application/pdf'], 'max_size_mb' => 1, 'is_required' => true, 'is_active' => true,
        ]);
        $id = $this->createRequest()->assertCreated()->json('data.id');
        $this->postJson("/api/v1/customer/insurance-requests/$id/submit")->assertUnprocessable();
        $this->postJson("/api/v1/customer/insurance-requests/$id/documents", [
            'requirement_id' => $requirement->id, 'file' => UploadedFile::fake()->create('registration.pdf', 100, 'application/pdf'),
        ])->assertCreated();
        $this->postJson("/api/v1/customer/insurance-requests/$id/submit")->assertOk();
    }

    public function test_document_requirement_rejects_disallowed_mime_type(): void
    {
        $this->customer();
        $requirement = ProductDocumentRequirement::create([
            'insurance_product_id' => $this->product->id, 'key' => 'registration', 'label_ar' => 'Registration',
            'file_types' => ['application/pdf'], 'max_size_mb' => 1, 'is_required' => true, 'is_active' => true,
        ]);
        $id = $this->createRequest()->assertCreated()->json('data.id');
        $this->postJson("/api/v1/customer/insurance-requests/$id/documents", [
            'requirement_id' => $requirement->id, 'file' => UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload'),
        ])->assertUnprocessable();
    }

    public function test_document_requirement_rejects_oversized_upload(): void
    {
        $this->customer();
        $requirement = ProductDocumentRequirement::create([
            'insurance_product_id' => $this->product->id, 'key' => 'registration', 'label_ar' => 'Registration',
            'file_types' => ['application/pdf'], 'max_size_mb' => 1, 'is_required' => true, 'is_active' => true,
        ]);
        $id = $this->createRequest()->assertCreated()->json('data.id');
        $this->postJson("/api/v1/customer/insurance-requests/$id/documents", [
            'requirement_id' => $requirement->id, 'file' => UploadedFile::fake()->create('large.pdf', 2048, 'application/pdf'),
        ])->assertUnprocessable();
    }

    public function test_request_rejects_an_expired_quote(): void
    {
        $quote = $this->quote();
        $quote->update(['expires_at' => now()->subMinute()]);
        $this->createRequest($quote)->assertUnprocessable();
        $this->assertDatabaseCount('insurance_requests', 0);
    }

    public function test_request_rejects_quote_from_a_different_plan(): void
    {
        $quote = $this->quote();
        $other = InsurancePlan::create([
            'insurance_product_id' => $this->product->id, 'code' => 'QA-24', 'name_ar' => 'QA Two years',
            'duration_months' => 24, 'base_price' => 500, 'currency' => 'LYD', 'is_active' => true,
        ]);
        $this->createRequest($quote, ['insurance_plan_id' => $other->id])->assertUnprocessable();
        $this->assertDatabaseCount('insurance_requests', 0);
    }

    public function test_officer_login_verification_history_stats_and_disabled_account(): void
    {
        $this->postJson('/api/v1/officer/auth/login', [
            'service_number' => 'qa-officer-001', 'password' => 'TestPass123!',
        ])->assertOk()->assertJsonMissingPath('data.officer.password');
        $policy = app(PolicyIssuanceService::class)->issueDirect($this->customer, $this->vehicle, $this->plan, $this->product);
        Sanctum::actingAs($this->officer, ['officer'], 'officer');
        foreach (['serial', 'qr'] as $method) {
            $this->postJson('/api/v1/officer/verify', [
                'serial' => $policy->serial_number, 'method' => $method,
            ])->assertOk()->assertJsonPath('data.outcome', 'active')->assertJsonPath('data.method', $method);
        }
        $this->postJson('/api/v1/officer/verify', ['serial' => 'QA-NOT-FOUND-001', 'method' => 'serial'])
            ->assertOk()->assertJsonPath('data.outcome', 'not_found');
        $this->getJson('/api/v1/officer/history')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/v1/officer/stats')->assertOk()->assertJsonPath('data.total_verifications', 3);
        $this->officer->update(['is_active' => false]);
        $this->postJson('/api/v1/officer/auth/login', [
            'service_number' => 'QA-OFFICER-001', 'password' => 'TestPass123!',
        ])->assertUnauthorized();
    }

    public function test_another_customer_cannot_read_or_quote_a_vehicle(): void
    {
        $other = User::create(['name' => 'Other', 'phone' => '0944444444', 'national_id' => '119900000003', 'password' => 'TestPass123!', 'status' => 'active']);
        Sanctum::actingAs($other, ['customer'], 'customer');
        $this->getJson('/api/v1/customer/vehicles/'.$this->vehicle->id)->assertNotFound();
        $this->postJson('/api/v1/customer/quotes', [
            'vehicle_id' => $this->vehicle->id, 'insurance_plan_id' => $this->plan->id,
        ])->assertUnprocessable();
    }

    public function test_notifications_unread_count_single_and_bulk_read(): void
    {
        $this->customer();
        $first = Notification::create([
            'user_id' => $this->customer->id, 'type' => 'qa', 'title' => 'QA Notice',
            'body' => 'QA notification content', 'is_read' => false,
        ]);
        Notification::create([
            'user_id' => $this->customer->id, 'type' => 'qa', 'title' => 'QA Notice 2',
            'body' => 'QA notification content', 'is_read' => false,
        ]);
        $this->getJson('/api/v1/customer/notifications')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/customer/notifications/unread-count')->assertJsonPath('data.unread_count', 2);
        $this->patchJson('/api/v1/customer/notifications/'.$first->id.'/read')->assertOk();
        $this->getJson('/api/v1/customer/notifications/unread-count')->assertJsonPath('data.unread_count', 1);
        $this->patchJson('/api/v1/customer/notifications/read-all')->assertOk();
        $this->getJson('/api/v1/customer/notifications/unread-count')->assertJsonPath('data.unread_count', 0);
    }
}
