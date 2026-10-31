<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\InsuranceCompany;
use App\Models\InsurancePlan;
use App\Models\InsuranceProduct;
use App\Models\Policy;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerClaimVehicleTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_claim_list_and_detail_include_the_insured_vehicle(): void
    {
        [$customer, $claim] = $this->makeClaimFor('0911111111', 'TEST-1');
        Sanctum::actingAs($customer, ['customer'], 'customer');

        $this->getJson('/api/v1/customer/claims')
            ->assertOk()
            ->assertJsonPath('data.0.policy.vehicle.plate_number', 'TEST-1')
            ->assertJsonPath('data.0.policy.vehicle.make', 'Toyota');

        $this->getJson("/api/v1/customer/claims/{$claim->id}")
            ->assertOk()
            ->assertJsonPath('data.policy.vehicle.plate_number', 'TEST-1')
            ->assertJsonPath('data.policy.vehicle.id', $claim->policy->vehicle_id);
    }

    public function test_customer_cannot_view_another_customers_claim(): void
    {
        [, $claim] = $this->makeClaimFor('0911111111', 'TEST-1');
        [$other] = $this->makeClaimFor('0922222222', 'TEST-2');
        Sanctum::actingAs($other, ['customer'], 'customer');

        $this->getJson("/api/v1/customer/claims/{$claim->id}")->assertNotFound();
    }

    /**
     * @return array{0: User, 1: Claim}
     */
    private function makeClaimFor(string $phone, string $plate): array
    {
        $company = InsuranceCompany::query()->firstOrCreate(
            ['code' => 'TEST'],
            ['name_ar' => 'شركة اختبار', 'status' => 'active'],
        );

        $product = InsuranceProduct::query()->create([
            'insurance_company_id' => $company->id,
            'code' => 'VEH-'.$plate,
            'name_ar' => 'تأمين مركبات',
            'category' => 'vehicle',
            'status' => 'active',
        ]);

        $plan = InsurancePlan::query()->create([
            'insurance_product_id' => $product->id,
            'code' => '12M-'.$plate,
            'name_ar' => 'سنة',
            'duration_months' => 12,
            'base_price' => 1000,
        ]);

        $customer = User::query()->create([
            'name' => 'عميل '.$phone,
            'phone' => $phone,
            'national_id' => '1'.str_pad($phone, 11, '0', STR_PAD_LEFT),
            'password' => 'secret123',
            'status' => 'active',
        ]);

        $vehicle = Vehicle::query()->create([
            'owner_id' => $customer->id,
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2020,
            'color' => 'أبيض',
            'plate_number' => $plate,
            'vehicle_type' => 'sedan',
        ]);

        $policy = Policy::query()->create([
            'policy_number' => 'POL-'.$plate,
            'serial_number' => 'LIC-'.$plate,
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
            'claim_number' => 'CLM-'.$plate,
            'policy_id' => $policy->id,
            'user_id' => $customer->id,
            'insurance_company_id' => $company->id,
            'status' => 'submitted',
            'incident_at' => now()->subDay(),
            'description' => 'حادث اختبار',
        ]);

        return [$customer, $claim];
    }
}
