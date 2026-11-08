<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Models\AdminUser;
use App\Models\InsuranceCompany;
use App\Models\InsurancePlan;
use App\Models\InsuranceProduct;
use App\Models\Officer;
use App\Models\Policy;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VerificationHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function policy(string $code): Policy
    {
        $company = InsuranceCompany::create(['code' => $code, 'name_ar' => $code, 'status' => 'active', 'policy_prefix' => $code, 'serial_prefix' => $code]);
        $product = InsuranceProduct::create(['insurance_company_id' => $company->id, 'code' => $code, 'name_ar' => $code, 'category' => 'vehicle', 'status' => 'active']);
        $plan = InsurancePlan::create(['insurance_product_id' => $product->id, 'code' => $code, 'name_ar' => $code, 'duration_months' => 12, 'base_price' => 100]);
        $user = User::factory()->create(['phone' => fake()->unique()->numerify('091#######'), 'national_id' => fake()->unique()->numerify('11990#######')]);
        $vehicle = Vehicle::create(['owner_id' => $user->id, 'make' => 'Toyota', 'model' => 'Corolla', 'year' => 2020, 'color' => 'White', 'plate_number' => $code, 'vehicle_type' => 'sedan']);

        return Policy::create(['policy_number' => $code, 'serial_number' => $code, 'insurance_company_id' => $company->id, 'insurance_product_id' => $product->id, 'insurance_plan_id' => $plan->id, 'owner_id' => $user->id, 'vehicle_id' => $vehicle->id, 'status' => 'active', 'starts_at' => now()->subDay(), 'expires_at' => now()->addYear(), 'issued_at' => now(), 'price' => 100]);
    }

    private function request(?int $companyId = null): Request
    {
        $admin = AdminUser::create(['name' => 'Analytics', 'email' => uniqid().'@example.test', 'password' => 'test-password', 'is_active' => true]);
        $role = Role::create(['name' => $companyId ? 'company_admin' : 'super_admin', 'label_ar' => 'مدير', 'scope' => $companyId ? 'company' : 'system']);
        DB::table('admin_user_roles')->insert(['admin_user_id' => $admin->id, 'role_id' => $role->id, 'insurance_company_id' => $companyId]);
        $request = Request::create('/', 'GET', ['refresh' => 1]);
        $request->setUserResolver(fn () => $admin);

        return $request;
    }

    public function test_company_dashboard_does_not_include_other_companies_customers_or_verifications(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(3));
        $own = $this->policy('OWN');
        $other = $this->policy('OTHER');
        $officer = Officer::create(['name' => 'Officer', 'service_number' => 'AN-1', 'password' => 'test-password', 'is_active' => true]);
        foreach ([$own, $other] as $policy) {
            VerificationHistory::create(['officer_id' => $officer->id, 'policy_id' => $policy->id, 'serial_number' => $policy->serial_number, 'verified_at' => now()]);
        }
        $request = $this->request($own->insurance_company_id);
        $controller = app(DashboardController::class);
        $data = $controller->overview($request)->getData(true)['data'];
        $this->assertSame(1, $data['customers']);
        $this->assertSame(1, $data['companies_total']);
        $this->assertSame(1, $data['verifications_today']);
        $this->assertSame(1, $data['policies_active']);
        $charts = $controller->charts($request)->getData(true)['data'];
        $this->assertSame(1, array_sum($charts['verifications_by_day']));
        $this->assertSame(1, array_sum($charts['policies_by_month']));
    }

    public function test_company_share_is_of_all_active_policies_and_growth_without_a_baseline_is_null(): void
    {
        $this->policy('ONE');
        $this->policy('TWO');
        $data = app(DashboardController::class)->overview($this->request())->getData(true)['data'];
        $this->assertSame(50, $data['top_companies'][0]['percent']);
        $this->assertSame(50, $data['top_companies'][1]['percent']);
        $this->assertNull($data['growth']['policies']);
        $this->assertSame(0, $data['monthly_target']);
    }
}
