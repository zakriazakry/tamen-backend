<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\InsuranceCompany;
use App\Models\InsurancePlan;
use App\Models\InsuranceProduct;
use App\Models\InsuranceQuote;
use App\Models\InsuranceRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InsuranceRequestPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function customer(string $wallet = '1000'): User
    {
        $user = User::query()->create([
            'name' => 'عميل', 'phone' => '0911111111', 'national_id' => '119900000001',
            'email' => 'customer@test.ly', 'password' => 'secret123', 'status' => 'active',
        ]);
        $user->wallet = $wallet;
        $user->save();

        return $user;
    }

    private function makeRequest(User $user, string $planPrice = '250', ?string $quoteTotal = '250'): InsuranceRequest
    {
        $company = InsuranceCompany::query()->create([
            'code' => 'TEST', 'name_ar' => 'شركة', 'status' => 'active',
            'policy_prefix' => 'TST', 'serial_prefix' => 'TST', 'auto_issue_enabled' => true,
        ]);

        $product = InsuranceProduct::query()->create([
            'insurance_company_id' => $company->id, 'code' => 'VEH', 'name_ar' => 'تأمين مركبات',
            'category' => 'vehicle', 'status' => 'active', 'requires_manual_review' => false,
        ]);

        $plan = InsurancePlan::query()->create([
            'insurance_product_id' => $product->id, 'code' => '12M', 'name_ar' => 'سنة',
            'duration_months' => 12, 'base_price' => $planPrice, 'currency' => 'LYD', 'is_active' => true,
        ]);

        $vehicle = Vehicle::query()->create([
            'owner_id' => $user->id, 'make' => 'Toyota', 'model' => 'Corolla', 'year' => 2020,
            'color' => 'أبيض', 'plate_number' => 'TEST-1', 'vehicle_type' => 'sedan',
        ]);

        $quoteId = null;
        if ($quoteTotal !== null) {
            $quote = InsuranceQuote::query()->create([
                'uuid' => (string) Str::uuid(), 'user_id' => $user->id, 'vehicle_id' => $vehicle->id,
                'insurance_company_id' => $company->id, 'insurance_product_id' => $product->id,
                'insurance_plan_id' => $plan->id, 'base_amount' => $quoteTotal, 'total_amount' => $quoteTotal,
                'currency' => 'LYD', 'expires_at' => now()->addDays(7), 'status' => 'active',
            ]);
            $quoteId = $quote->id;
        }

        return InsuranceRequest::query()->create([
            'request_number' => 'REQ-TEST-'.Str::random(6),
            'user_id' => $user->id, 'vehicle_id' => $vehicle->id,
            'insurance_company_id' => $company->id, 'insurance_product_id' => $product->id,
            'insurance_plan_id' => $plan->id, 'quote_id' => $quoteId, 'status' => 'pending_documents',
        ]);
    }

    public function test_submit_charges_the_full_fee_from_the_wallet(): void
    {
        $user = $this->customer('1000');
        $request = $this->makeRequest($user, '250', '250');
        Sanctum::actingAs($user, ['*'], 'customer');

        $this->postJson("/api/v1/customer/insurance-requests/{$request->id}/submit")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('750.000', app(WalletService::class)->getBalance($user));

        $invoice = Invoice::query()->where('insurance_request_id', $request->id)->first();
        $this->assertNotNull($invoice);
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('250.000', number_format((float) $invoice->amount, 3, '.', ''));

        $this->assertDatabaseHas('payments', ['invoice_id' => $invoice->id, 'provider' => 'wallet', 'status' => 'paid']);
        $this->assertDatabaseHas('wallet_transactions', ['reference' => 'invoice-payment:'.$invoice->id, 'type' => 'debit']);
        $this->assertNotSame('pending_documents', $request->fresh()->status);
    }

    public function test_submit_is_blocked_when_the_balance_is_insufficient(): void
    {
        $user = $this->customer('100');
        $request = $this->makeRequest($user, '250', '250');
        Sanctum::actingAs($user, ['*'], 'customer');

        $this->postJson("/api/v1/customer/insurance-requests/{$request->id}/submit")
            ->assertStatus(422)
            ->assertJsonPath('code', 'INSUFFICIENT_BALANCE');

        $this->assertSame('100.000', app(WalletService::class)->getBalance($user));
        $this->assertSame('pending_documents', $request->fresh()->status);
        $this->assertSame(0, Invoice::query()->where('insurance_request_id', $request->id)->count());
        $this->assertSame(0, WalletTransaction::query()->count());
    }

    public function test_submit_uses_the_quote_total_over_the_plan_price(): void
    {
        $user = $this->customer('1000');
        $request = $this->makeRequest($user, '250', '400');
        Sanctum::actingAs($user, ['*'], 'customer');

        $this->postJson("/api/v1/customer/insurance-requests/{$request->id}/submit")->assertOk();

        $this->assertSame('600.000', app(WalletService::class)->getBalance($user));
        $this->assertDatabaseHas('invoices', ['insurance_request_id' => $request->id, 'amount' => 400, 'status' => 'paid']);
    }

    public function test_submit_does_not_charge_twice(): void
    {
        $user = $this->customer('1000');
        $request = $this->makeRequest($user, '250', '250');
        Sanctum::actingAs($user, ['*'], 'customer');

        $this->postJson("/api/v1/customer/insurance-requests/{$request->id}/submit")->assertOk();

        $this->postJson("/api/v1/customer/insurance-requests/{$request->id}/submit")
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVALID_STATE');

        $this->assertSame('750.000', app(WalletService::class)->getBalance($user));
        $this->assertSame(1, WalletTransaction::query()->where('user_id', $user->id)->count());
        $this->assertSame(1, Invoice::query()->where('insurance_request_id', $request->id)->count());
    }

    public function test_admin_issuance_reuses_the_paid_invoice_without_double_payment(): void
    {
        $user = $this->customer('1000');
        $request = $this->makeRequest($user, '250', '250');
        Sanctum::actingAs($user, ['*'], 'customer');
        $this->postJson("/api/v1/customer/insurance-requests/{$request->id}/submit")->assertOk();
        $this->assertSame('approved', $request->fresh()->status);

        Sanctum::actingAs($this->superAdmin(), ['*'], 'admin');
        $this->postJson("/api/v1/admin/insurance-requests/{$request->id}/issue")->assertOk();

        $this->assertSame('750.000', app(WalletService::class)->getBalance($user));
        $this->assertSame(1, Invoice::query()->where('insurance_request_id', $request->id)->count());

        $invoice = Invoice::query()->where('insurance_request_id', $request->id)->first();
        $this->assertSame(1, Payment::query()->where('invoice_id', $invoice->id)->count());
        $this->assertDatabaseHas('payments', ['invoice_id' => $invoice->id, 'provider' => 'wallet']);
        $this->assertSame('issued', $request->fresh()->status);
    }

    public function test_cancelling_a_submitted_request_refunds_the_wallet_once(): void
    {
        $user = $this->customer('1000');
        $request = $this->makeRequest($user, '250', '250');
        Sanctum::actingAs($user, ['*'], 'customer');
        $this->postJson("/api/v1/customer/insurance-requests/{$request->id}/submit")->assertOk();

        $this->postJson("/api/v1/customer/insurance-requests/{$request->id}/cancel")->assertOk();

        $this->assertSame('1000.000', app(WalletService::class)->getBalance($user));
        $this->assertDatabaseHas('invoices', [
            'insurance_request_id' => $request->id,
            'status' => 'refunded',
        ]);
    }

    private function superAdmin(): AdminUser
    {
        $role = Role::query()->firstOrCreate(
            ['name' => 'super_admin'],
            ['label_ar' => 'مدير النظام', 'scope' => Role::SCOPE_SYSTEM],
        );

        $admin = AdminUser::query()->create([
            'name' => 'مدير', 'email' => 'root@test.ly', 'password' => 'secret123', 'is_active' => true,
        ]);

        DB::table('admin_user_roles')->insert([
            'admin_user_id' => $admin->id, 'role_id' => $role->id,
            'insurance_company_id' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $admin;
    }
}
