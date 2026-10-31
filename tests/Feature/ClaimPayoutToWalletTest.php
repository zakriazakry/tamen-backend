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
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClaimPayoutToWalletTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeAdmin();
        Sanctum::actingAs($this->admin, ['*'], 'admin');
    }

    public function test_paying_an_approved_claim_credits_the_approved_amount_to_the_wallet(): void
    {
        [$customer, $claim] = $this->makeApprovedClaim(1000);

        $this->postJson("/api/v1/admin/claims/{$claim->id}/pay")
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');

        $this->assertEquals(1000, (float) $customer->fresh()->wallet);

        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $customer->id,
            'type' => WalletTransaction::TYPE_CREDIT,
            'reference' => 'claim-payout:'.$claim->id,
        ]);
    }

    public function test_paying_the_same_claim_twice_does_not_credit_again(): void
    {
        [$customer, $claim] = $this->makeApprovedClaim(750);

        $this->postJson("/api/v1/admin/claims/{$claim->id}/pay")->assertOk();
        $this->postJson("/api/v1/admin/claims/{$claim->id}/pay")->assertStatus(422);

        $this->assertEquals(750, (float) $customer->fresh()->wallet);
        $this->assertSame(
            1,
            WalletTransaction::query()->where('reference', 'claim-payout:'.$claim->id)->count(),
        );
    }

    public function test_a_zero_approved_amount_is_not_paid(): void
    {
        [$customer, $claim] = $this->makeApprovedClaim(0);

        $this->postJson("/api/v1/admin/claims/{$claim->id}/pay")->assertStatus(422);

        $this->assertEquals(0, (float) $customer->fresh()->wallet);
        $this->assertSame('approved', $claim->fresh()->status);
    }

    public function test_the_customer_sees_the_payout_in_wallet_transactions(): void
    {
        [$customer, $claim] = $this->makeApprovedClaim(500);
        $this->postJson("/api/v1/admin/claims/{$claim->id}/pay")->assertOk();

        Sanctum::actingAs($customer, ['customer'], 'customer');

        $this->getJson('/api/v1/customer/wallet/transactions')
            ->assertOk()
            ->assertJsonPath('data.0.amount', '500.000');
    }

    // -----------------------------------------------------------------

    private function makeAdmin(): AdminUser
    {
        $role = Role::query()->firstOrCreate(['name' => 'super_admin'], ['label_ar' => 'مدير النظام']);

        $admin = AdminUser::query()->create([
            'name' => 'مدير النظام',
            'email' => 'admin@payout.test',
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

        return $admin;
    }

    /**
     * @return array{0: User, 1: Claim}
     */
    private function makeApprovedClaim(float $approvedAmount): array
    {
        $company = InsuranceCompany::query()->create([
            'code' => 'PAY',
            'name_ar' => 'شركة صرف',
            'status' => 'active',
        ]);

        $product = InsuranceProduct::query()->create([
            'insurance_company_id' => $company->id,
            'code' => 'VEH-PAY',
            'name_ar' => 'تأمين مركبات',
            'category' => 'vehicle',
            'status' => 'active',
        ]);

        $plan = InsurancePlan::query()->create([
            'insurance_product_id' => $product->id,
            'code' => '12M-PAY',
            'name_ar' => 'سنة',
            'duration_months' => 12,
            'base_price' => 1000,
        ]);

        $customer = User::query()->create([
            'name' => 'عميل صرف',
            'phone' => '0933333333',
            'national_id' => '119900000333',
            'password' => 'secret123',
            'status' => 'active',
        ]);

        $vehicle = Vehicle::query()->create([
            'owner_id' => $customer->id,
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2020,
            'color' => 'أبيض',
            'plate_number' => 'PAY-1',
            'vehicle_type' => 'sedan',
        ]);

        $policy = Policy::query()->create([
            'policy_number' => 'POL-PAY-1',
            'serial_number' => 'LIC-PAY-1',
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

        $claim = Claim::query()->create([
            'claim_number' => 'CLM-PAY-1',
            'policy_id' => $policy->id,
            'user_id' => $customer->id,
            'insurance_company_id' => $company->id,
            'status' => 'approved',
            'incident_at' => now()->subDay(),
            'description' => 'حادث صرف',
            'requested_amount' => $approvedAmount,
            'approved_amount' => $approvedAmount,
        ]);

        return [$customer, $claim];
    }
}
