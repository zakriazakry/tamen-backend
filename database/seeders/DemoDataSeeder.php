<?php

namespace Database\Seeders;

use App\Models\ActivityHistory;
use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Models\Claim;
use App\Models\InsuranceCompany;
use App\Models\InsuranceCompanyBranch;
use App\Models\InsurancePlan;
use App\Models\InsuranceProduct;
use App\Models\InsuranceRequest;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\Officer;
use App\Models\Payment;
use App\Models\PlanPricingRule;
use App\Models\Policy;
use App\Models\ProductDocumentRequirement;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VerificationHistory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Rich, idempotent demo dataset for the admin panel.
 *
 * Safe to re-run: every record is keyed on a deterministic unique column
 * and only inserted when missing. Nothing is deleted.
 */
class DemoDataSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'Tamen@2026';

    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $admin = $this->ensureAdmins();
        $companies = $this->ensureCompanies($admin);
        $this->ensureBranches($companies);
        $companies->each(fn (InsuranceCompany $company) => $this->ensureCompanyAdmin($company));

        $catalog = $this->ensureCatalog($companies);
        $this->ensureSettings($admin);

        $customers = $this->ensureCustomers();
        $officers = $this->ensureOfficers();

        $this->ensureRequests($customers, $catalog);
        $this->ensurePoliciesInvoices($customers, $catalog, $admin);
        $this->ensureClaims($admin);
        $this->ensureVerifications($officers);
        $this->ensureNotificationsAndActivity($customers);
        $this->ensureAuditLogs($admin);

        $this->command?->newLine();
        $this->command?->info('Demo data ready. Admin panel accounts:');
        $this->command?->line('  • admin@tamen.ly          — مدير النظام (كلمة المرور الحالية كما هي)');
        $this->command?->line('  • company@libya-ins.ly    — مدير شركة ليبيا (كلمة المرور الحالية كما هي)');
        $this->command?->line('  • admin@watan.ly / admin@aman.ly — مدير شركة — كلمة المرور: '.self::DEMO_PASSWORD);
        $this->command?->line('  • OFFICER-001 … OFFICER-006 — ضباط — كلمة المرور: officer123');
    }

    // -----------------------------------------------------------------
    // Admins & roles
    // -----------------------------------------------------------------

    private function ensureAdmins(): AdminUser
    {
        $admin = AdminUser::query()->where('email', 'admin@tamen.ly')->first();

        if (! $admin) {
            $admin = AdminUser::create([
                'name' => 'مدير النظام',
                'email' => 'admin@tamen.ly',
                'phone' => '0910000001',
                'password' => self::DEMO_PASSWORD,
                'is_active' => true,
            ]);
        }

        $superRole = Role::query()->where('name', 'super_admin')->first();

        if ($superRole) {
            $admin->roles()->syncWithoutDetaching([$superRole->id => ['insurance_company_id' => null]]);
        }

        return $admin;
    }

    private function ensureCompanyAdmin(InsuranceCompany $company): void
    {
        $email = match ($company->code) {
            'WATAN' => 'admin@watan.ly',
            'AMAN' => 'admin@aman.ly',
            'SAHARA' => 'admin@sahara.ly',
            default => 'company@libya-ins.ly',
        };

        $admin = AdminUser::query()->where('email', $email)->first();

        if (! $admin) {
            $admin = AdminUser::create([
                'name' => 'إدارة '.$company->name_ar,
                'email' => $email,
                'phone' => '09100000'.str_pad((string) $company->id, 2, '0', STR_PAD_LEFT),
                'password' => self::DEMO_PASSWORD,
                'is_active' => true,
            ]);
        }

        $company->adminUsers()->syncWithoutDetaching([$admin->id => ['is_primary' => true]]);

        $role = Role::query()->where('name', 'company_admin')->first();

        if ($role) {
            DB::table('admin_user_roles')->updateOrInsert(
                ['admin_user_id' => $admin->id, 'role_id' => $role->id, 'insurance_company_id' => $company->id],
                ['created_at' => now(), 'updated_at' => now()],
            );
        }
    }

    // -----------------------------------------------------------------
    // Companies, branches, catalog
    // -----------------------------------------------------------------

    private function ensureCompanies(AdminUser $admin): Collection
    {
        $definitions = [
            [
                'code' => 'LIBYA', 'name_ar' => 'شركة ليبيا للتأمين', 'name_en' => 'Libya Insurance',
                'legal_name' => 'شركة ليبيا للتأمين المساهمة', 'phone' => '0214440001', 'email' => 'info@libya-ins.ly',
                'website' => 'libya-ins.ly', 'address' => 'طرابلس - شارع الجمهورية', 'status' => 'active',
                'policy_prefix' => 'LIB', 'serial_prefix' => 'LIC', 'auto_issue_enabled' => true,
            ],
            [
                'code' => 'WATAN', 'name_ar' => 'الشركة الوطنية للتأمين', 'name_en' => 'Al Watan Insurance',
                'legal_name' => 'الشركة الوطنية للتأمين المساهمة', 'phone' => '0213330002', 'email' => 'info@watan.ly',
                'website' => 'watan.ly', 'address' => 'طرابلس - شارع عمر المختار', 'status' => 'active',
                'policy_prefix' => 'WAT', 'serial_prefix' => 'WTN', 'auto_issue_enabled' => true,
            ],
            [
                'code' => 'AMAN', 'name_ar' => 'شركة الأمان للتأمين', 'name_en' => 'Aman Insurance',
                'legal_name' => 'شركة الأمان للتأمين المساهمة', 'phone' => '0615550003', 'email' => 'info@aman.ly',
                'website' => 'aman.ly', 'address' => 'بنغازي - شارع الفاتح', 'status' => 'active',
                'policy_prefix' => 'AMN', 'serial_prefix' => 'AMN', 'auto_issue_enabled' => false,
            ],
            [
                'code' => 'SAHARA', 'name_ar' => 'شركة الصحراء للتأمين', 'name_en' => 'Sahara Insurance',
                'legal_name' => 'شركة الصحراء للتأمين المساهمة', 'phone' => '0512220004', 'email' => 'info@sahara.ly',
                'website' => 'sahara.ly', 'address' => 'سبها - المركز التجاري', 'status' => 'inactive',
                'policy_prefix' => 'SH', 'serial_prefix' => 'SHR', 'auto_issue_enabled' => false,
            ],
        ];

        return collect($definitions)->map(function (array $definition) use ($admin) {
            return InsuranceCompany::query()->updateOrCreate(
                ['code' => $definition['code']],
                $definition + ['created_by' => $admin->id],
            );
        });
    }

    private function ensureBranches(Collection $companies): void
    {
        $branches = [
            'LIBYA' => [
                ['name' => 'الفرع الرئيسي - طرابلس', 'code' => 'TRP', 'city' => 'طرابلس', 'phone' => '0214440001', 'address' => 'شارع الجمهورية'],
                ['name' => 'فرع بنغازي', 'code' => 'BEN', 'city' => 'بنغازي', 'phone' => '0615550111', 'address' => 'شارع الفاتح'],
                ['name' => 'فرع مصراتة', 'code' => 'MIS', 'city' => 'مصراتة', 'phone' => '0513330222', 'address' => 'الطريق الدائري'],
            ],
            'WATAN' => [
                ['name' => 'الفرع الرئيسي - طرابلس', 'code' => 'TRP', 'city' => 'طرابلس', 'phone' => '0213330002', 'address' => 'شارع عمر المختار'],
                ['name' => 'فرع الزاوية', 'code' => 'ZWY', 'city' => 'الزاوية', 'phone' => '0234440333'],
            ],
            'AMAN' => [
                ['name' => 'الفرع الرئيسي - بنغازي', 'code' => 'BEN', 'city' => 'بنغازي', 'phone' => '0615550003', 'address' => 'شارع دبي'],
                ['name' => 'فرع البيضاء', 'code' => 'BYD', 'city' => 'البيضاء', 'phone' => '0624440444'],
            ],
        ];

        foreach ($companies as $company) {
            foreach ($branches[$company->code] ?? [] as $branch) {
                InsuranceCompanyBranch::query()->updateOrCreate(
                    ['insurance_company_id' => $company->id, 'code' => $branch['code']],
                    $branch + ['insurance_company_id' => $company->id, 'is_active' => true],
                );
            }
        }
    }

    /**
     * @return Collection<int, array{0: InsuranceProduct, 1: InsurancePlan}> [product, plan] pairs
     */
    private function ensureCatalog(Collection $companies): Collection
    {
        $companiesByCode = $companies->keyBy('code');

        $definitions = [
            [
                'company' => 'LIBYA', 'code' => 'VEH_THIRD', 'name_ar' => 'تأمين المركبات ضد الغير',
                'name_en' => 'Third Party Vehicle', 'category' => 'third_party', 'requires_manual_review' => false,
                'plans' => [
                    ['code' => '3M', 'name_ar' => 'ضد الغير - 3 أشهر', 'duration_months' => 3, 'base_price' => 320],
                    ['code' => '6M', 'name_ar' => 'ضد الغير - 6 أشهر', 'duration_months' => 6, 'base_price' => 520],
                    ['code' => '12M', 'name_ar' => 'ضد الغير - سنة', 'duration_months' => 12, 'base_price' => 880],
                ],
            ],
            [
                'company' => 'LIBYA', 'code' => 'VEH_FULL', 'name_ar' => 'تأمين شامل للمركبات',
                'name_en' => 'Comprehensive Vehicle', 'category' => 'comprehensive', 'requires_manual_review' => true,
                'plans' => [
                    ['code' => '12M', 'name_ar' => 'شامل - سنة', 'duration_months' => 12, 'base_price' => 1500],
                ],
            ],
            [
                'company' => 'WATAN', 'code' => 'VEH_THIRD', 'name_ar' => 'ضد الغير',
                'name_en' => 'Third Party', 'category' => 'third_party', 'requires_manual_review' => false,
                'plans' => [
                    ['code' => '6M', 'name_ar' => 'ضد الغير - 6 أشهر', 'duration_months' => 6, 'base_price' => 470],
                    ['code' => '12M', 'name_ar' => 'ضد الغير - سنة', 'duration_months' => 12, 'base_price' => 790],
                ],
            ],
            [
                'company' => 'WATAN', 'code' => 'HEALTH', 'name_ar' => 'تأمين صحي عائلي',
                'name_en' => 'Family Health', 'category' => 'other', 'requires_manual_review' => false,
                'plans' => [
                    ['code' => '12M', 'name_ar' => 'صحي عائلي - سنة', 'duration_months' => 12, 'base_price' => 2200],
                ],
            ],
            [
                'company' => 'AMAN', 'code' => 'VEH_FULL', 'name_ar' => 'تأمين شامل',
                'name_en' => 'Comprehensive', 'category' => 'comprehensive', 'requires_manual_review' => false,
                'plans' => [
                    ['code' => '12M', 'name_ar' => 'شامل - سنة', 'duration_months' => 12, 'base_price' => 1350],
                ],
            ],
            [
                'company' => 'AMAN', 'code' => 'CIVIL', 'name_ar' => 'المسؤولية المدنية',
                'name_en' => 'Civil Liability', 'category' => 'third_party', 'requires_manual_review' => false,
                'plans' => [
                    ['code' => '12M', 'name_ar' => 'مسؤولية مدنية - سنة', 'duration_months' => 12, 'base_price' => 650],
                ],
            ],
        ];

        $pairs = collect();

        foreach ($definitions as $definition) {
            $company = $companiesByCode[$definition['company']] ?? null;

            if (! $company) {
                continue;
            }

            $product = InsuranceProduct::query()->updateOrCreate(
                ['insurance_company_id' => $company->id, 'code' => $definition['code']],
                [
                    'name_ar' => $definition['name_ar'],
                    'name_en' => $definition['name_en'],
                    'description' => 'تغطية '.$definition['name_ar'].' المقدمة من '.$company->name_ar.'.',
                    'category' => $definition['category'],
                    'status' => 'active',
                    'requires_manual_review' => $definition['requires_manual_review'],
                ],
            );

            $this->ensureRequirements($product);

            foreach ($definition['plans'] as $planDefinition) {
                $plan = InsurancePlan::query()->updateOrCreate(
                    ['insurance_product_id' => $product->id, 'code' => $planDefinition['code']],
                    [
                        'name_ar' => $planDefinition['name_ar'],
                        'name_en' => null,
                        'duration_months' => $planDefinition['duration_months'],
                        'base_price' => $planDefinition['base_price'],
                        'currency' => 'LYD',
                        'is_active' => true,
                        'display_order' => 0,
                    ],
                );

                $this->ensurePricingRules($plan);
                $pairs->push([$product, $plan]);
            }
        }

        return $pairs;
    }

    private function ensureRequirements(InsuranceProduct $product): void
    {
        $requirements = [
            ['key' => 'national_id', 'label_ar' => 'صورة البطاقة الوطنية', 'is_required' => true, 'display_order' => 1],
            ['key' => 'vehicle_license', 'label_ar' => 'رخصة المركبة', 'is_required' => true, 'display_order' => 2],
            ['key' => 'driving_license', 'label_ar' => 'رخصة القيادة', 'is_required' => true, 'display_order' => 3],
            ['key' => 'vehicle_photos', 'label_ar' => 'صور المركبة (4 جهات)', 'is_required' => false, 'display_order' => 4],
        ];

        foreach ($requirements as $requirement) {
            ProductDocumentRequirement::query()->updateOrCreate(
                ['insurance_product_id' => $product->id, 'key' => $requirement['key']],
                $requirement + [
                    'insurance_product_id' => $product->id,
                    'label_en' => null,
                    'file_types' => ['jpg', 'jpeg', 'png', 'pdf'],
                    'max_size_mb' => 5,
                    'is_active' => true,
                ],
            );
        }
    }

    private function ensurePricingRules(InsurancePlan $plan): void
    {
        if ($plan->pricingRules()->exists()) {
            return;
        }

        if ($plan->duration_months >= 12) {
            PlanPricingRule::query()->create([
                'insurance_plan_id' => $plan->id,
                'name' => 'تحميل إضافي للمركبات القديمة',
                'rule_type' => 'fixed_adjustment',
                'condition_key' => 'vehicle_year',
                'operator' => 'lt',
                'condition_value' => [2010],
                'adjustment_value' => 25,
                'priority' => 1,
                'is_active' => true,
            ]);
        }

        PlanPricingRule::query()->create([
            'insurance_plan_id' => $plan->id,
            'name' => 'نسبة إضافية للدفع الرباعي',
            'rule_type' => 'percentage',
            'condition_key' => 'vehicle_type',
            'operator' => 'in',
            'condition_value' => ['suv', 'pickup'],
            'adjustment_value' => 8,
            'priority' => 2,
            'is_active' => true,
        ]);
    }

    private function ensureSettings(AdminUser $admin): void
    {
        $values = [
            'monthly_target' => 5000,
            'default_currency' => 'LYD',
            'support_email' => 'support@tamen.ly',
            'support_phone' => '0910000099',
            'auto_issue_policies' => true,
            'policy_expiry_warning_days' => 30,
            'claims_sla_days' => 7,
        ];

        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
                    'type' => Setting::DEFINITIONS[$key]['type'] ?? 'string',
                    'group' => Setting::DEFINITIONS[$key]['group'] ?? 'general',
                    'label_ar' => Setting::DEFINITIONS[$key]['label_ar'] ?? null,
                    'updated_by' => $admin->id,
                ],
            );
        }
    }

    // -----------------------------------------------------------------
    // Customers, vehicles, officers
    // -----------------------------------------------------------------

    private function ensureCustomers(): Collection
    {
        $names = [
            'أحمد سالم', 'محمد الفيتوري', 'فاطمة الزهراء', 'علي بن سعيد', 'خديجة المبروك',
            'يوسف القذافي', 'سارة الترهوني', 'عمر الجحاوي', 'ليلى الشريف', 'إبراهيم الكيلاني',
            'نور الدين', 'مريم بن عامر', 'خالد الورفلي', 'أمينة البوسيفي', 'حسن الشلوي',
            'زينب الأسمر', 'طارق القمودي', 'هند العريبي', 'سليمان الغول', 'رقية الطرابلسي',
            'مصطفى الزنتاني', 'نجاة الحاسي', 'عبد الرحمن الهوني', 'أسماء بن دخيل',
        ];

        $makeModels = [
            ['make' => 'Toyota', 'model' => 'Corolla', 'type' => 'sedan', 'year' => 2021, 'color' => 'أبيض'],
            ['make' => 'Hyundai', 'model' => 'Elantra', 'type' => 'sedan', 'year' => 2020, 'color' => 'فضي'],
            ['make' => 'Kia', 'model' => 'Sportage', 'type' => 'suv', 'year' => 2022, 'color' => 'أسود'],
            ['make' => 'Toyota', 'model' => 'Hilux', 'type' => 'pickup', 'year' => 2019, 'color' => 'رمادي'],
            ['make' => 'Nissan', 'model' => 'Sunny', 'type' => 'sedan', 'year' => 2018, 'color' => 'أزرق'],
            ['make' => 'Chevrolet', 'model' => 'Optra', 'type' => 'sedan', 'year' => 2017, 'color' => 'أحمر'],
        ];

        $customers = collect();

        foreach ($names as $index => $name) {
            $i = $index + 1;
            $nationalId = '1'.str_pad((string) (19900000000 + $i), 11, '0', STR_PAD_LEFT);

            $customer = User::query()->updateOrCreate(
                ['national_id' => $nationalId],
                [
                    'name' => $name,
                    'phone' => '0942'.str_pad((string) (100000 + $i), 6, '0', STR_PAD_LEFT),
                    'email' => 'customer'.$i.'@example.ly',
                    'password' => self::DEMO_PASSWORD,
                    'status' => match (true) {
                        $i % 11 === 0 => 'blocked',
                        $i % 7 === 0 => 'pending',
                        default => 'active',
                    },
                    'phone_verified_at' => now()->subDays($i),
                    'created_at' => now()->subDays(230 - ($i * 9)),
                ],
            );

            $customer->forceFill([
                'created_at' => now()->subDays(230 - ($i * 9)),
                'updated_at' => now()->subDays(230 - ($i * 9)),
            ])->saveQuietly();

            $customers->push($customer);

            // 1–2 vehicles per customer.
            $vehicleCount = $i % 3 === 0 ? 2 : 1;

            for ($v = 0; $v < $vehicleCount; $v++) {
                $spec = $makeModels[($index + $v) % count($makeModels)];
                $plate = 'DEMO-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT).'-'.($v + 1);

                Vehicle::query()->updateOrCreate(
                    ['plate_number' => $plate],
                    [
                        'owner_id' => $customer->id,
                        'make' => $spec['make'],
                        'model' => $spec['model'],
                        'year' => $spec['year'],
                        'color' => $spec['color'],
                        'vin' => 'VIN'.str_pad((string) ($i * 10 + $v), 14, '0', STR_PAD_LEFT),
                        'registration_number' => 'REG-'.$i.'-'.($v + 1),
                        'vehicle_type' => $spec['type'],
                        'status' => 'active',
                    ],
                );
            }
        }

        return $customers;
    }

    private function ensureOfficers(): Collection
    {
        $definitions = [
            ['OFFICER-001', 'مفتاح عبد الله', 'طرابلس', '0911000001'],
            ['OFFICER-002', 'سالم الدرسي', 'بنغازي', '0911000002'],
            ['OFFICER-003', 'هدى الفلاح', 'مصراتة', '0911000003'],
            ['OFFICER-004', 'ناجي التومي', 'الزاوية', '0911000004'],
            ['OFFICER-005', 'ريم الشيباني', 'البيضاء', '0911000005'],
            ['OFFICER-006', 'عادل بن حامد', 'سبها', '0911000006'],
        ];

        return collect($definitions)->map(function (array $definition) {
            [$serviceNumber, $name, $station, $phone] = $definition;

            $officer = Officer::query()->where('service_number', $serviceNumber)->first();

            if (! $officer) {
                $officer = Officer::query()->create([
                    'service_number' => $serviceNumber,
                    'name' => $name,
                    'station' => $station,
                    'phone' => $phone,
                    'password' => Hash::make('officer123'),
                    'is_active' => true,
                    'last_login_at' => now()->subHours(random_int(1, 48)),
                ]);
            } else {
                $officer->update([
                    'name' => $name,
                    'station' => $station,
                    'phone' => $phone,
                    'is_active' => true,
                ]);
            }

            return $officer;
        });
    }

    // -----------------------------------------------------------------
    // Requests, policies, invoices, payments
    // -----------------------------------------------------------------

    private function ensureRequests(Collection $customers, Collection $catalog): void
    {
        if (InsuranceRequest::query()->where('request_number', 'like', 'DEMO-REQ-%')->exists()) {
            return;
        }

        $statuses = [
            'pending_documents', 'pending_review', 'pending_review', 'pending_review',
            'approved', 'pending_payment', 'paid', 'issued', 'issued', 'rejected',
            'cancelled', 'draft', 'pending_review', 'pending_documents', 'approved', 'issued',
        ];

        $vehicles = Vehicle::query()->orderBy('id')->get();

        foreach ($statuses as $index => $status) {
            $customer = $customers[$index % $customers->count()];
            $vehicle = $vehicles->firstWhere('owner_id', $customer->id) ?? $vehicles->first();

            if (! $vehicle) {
                continue;
            }

            [$product, $plan] = $catalog[$index % $catalog->count()];

            $createdAt = now()->subDays(random_int(1, 120))->subMinutes(random_int(0, 1440));
            $submittedAt = in_array($status, ['draft'], true) ? null : $createdAt->copy()->addHours(2);

            $request = InsuranceRequest::query()->create([
                'request_number' => 'DEMO-REQ-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'user_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'insurance_company_id' => $product->insurance_company_id,
                'insurance_product_id' => $product->id,
                'insurance_plan_id' => $plan->id,
                'status' => $status,
                'submitted_at' => $submittedAt,
                'reviewed_at' => in_array($status, ['approved', 'pending_payment', 'paid', 'issued', 'rejected'], true)
                    ? $createdAt->copy()->addDay()
                    : null,
                'rejection_reason' => $status === 'rejected' ? 'المستندات المقدمة غير واضحة' : null,
                'metadata' => ['total_amount' => (float) $plan->base_price, 'currency' => $plan->currency],
            ]);

            $request->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
        }
    }

    private function ensurePoliciesInvoices(Collection $customers, Collection $catalog, AdminUser $admin): void
    {
        if (Policy::query()->where('serial_number', 'like', 'DEMO-%')->exists()) {
            return;
        }

        $vehicles = Vehicle::query()->orderBy('id')->get();
        $requests = InsuranceRequest::query()->where('request_number', 'like', 'DEMO-REQ-%')->orderBy('id')->get();

        for ($i = 1; $i <= 26; $i++) {
            $customer = $customers[$i % $customers->count()];
            $vehicle = $vehicles->where('owner_id', $customer->id)->first() ?? $vehicles->first();

            if (! $vehicle) {
                continue;
            }

            [$product, $plan] = $catalog[$i % $catalog->count()];

            $issuedAt = now()->subDays(random_int(2, 330))->subMinutes(random_int(0, 1440));
            $startsAt = $issuedAt->copy()->startOfDay();
            $expiresAt = $startsAt->copy()->addMonths($plan->duration_months);
            $isRevoked = $i % 9 === 0;
            $isCancelled = $i % 13 === 0;

            $status = match (true) {
                $isRevoked => 'revoked',
                $isCancelled => 'cancelled',
                default => 'active',
            };

            $price = round((float) $plan->base_price * (1 + (($i % 5) - 2) * 0.03), 3);

            $policy = Policy::query()->create([
                'policy_number' => 'DEMO-POL-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'serial_number' => 'DEMO-LIC-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'insurance_company_id' => $product->insurance_company_id,
                'insurance_product_id' => $product->id,
                'insurance_plan_id' => $plan->id,
                'insurance_request_id' => $requests->get($i % max(1, $requests->count()))?->id,
                'owner_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'status' => $status,
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt,
                'issued_at' => $issuedAt,
                'revoked_at' => $isRevoked || $isCancelled ? $issuedAt->copy()->addDays(20) : null,
                'revoked_by' => $isRevoked || $isCancelled ? $admin->id : null,
                'revoke_reason' => $isRevoked ? 'بناءً على طلب العميل' : ($isCancelled ? 'عدم إتمام الدفع' : null),
                'price' => $price,
                'currency' => $plan->currency,
                'policy_data_snapshot' => [
                    'vehicle' => $vehicle->only(['make', 'model', 'year', 'plate_number']),
                    'plan' => $plan->only(['id', 'name_ar', 'duration_months']),
                ],
            ]);

            $policy->forceFill(['created_at' => $issuedAt, 'updated_at' => $issuedAt])->saveQuietly();

            // Invoice (paid for most of them).
            $invoiceStatus = match (true) {
                $i % 8 === 0 => 'pending',
                $i % 15 === 0 => 'failed',
                default => 'paid',
            };

            $paidAt = $invoiceStatus === 'paid' ? $issuedAt->copy()->addMinutes(random_int(10, 300)) : null;

            $invoice = Invoice::query()->create([
                'invoice_number' => 'DEMO-INV-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'user_id' => $customer->id,
                'insurance_company_id' => $product->insurance_company_id,
                'vehicle_id' => $vehicle->id,
                'policy_id' => $policy->id,
                'subtotal' => $price,
                'fees' => 5,
                'tax' => 0,
                'discount' => 0,
                'amount' => $price + 5,
                'currency' => $plan->currency,
                'status' => $invoiceStatus,
                'description' => 'قسط وثيقة '.$policy->policy_number,
                'due_at' => $issuedAt->copy()->addDays(7),
                'paid_at' => $paidAt,
            ]);

            $invoice->forceFill(['created_at' => $issuedAt, 'updated_at' => $paidAt ?? $issuedAt])->saveQuietly();

            $policy->forceFill(['invoice_id' => $invoice->id])->saveQuietly();

            if ($invoiceStatus === 'paid') {
                $payment = Payment::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'invoice_id' => $invoice->id,
                    'user_id' => $customer->id,
                    'provider' => 'mock',
                    'provider_transaction_id' => 'TX-DEMO-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                    'amount' => $price + 5,
                    'currency' => $plan->currency,
                    'status' => 'paid',
                    'request_payload' => ['invoice_id' => $invoice->id, 'amount' => $price + 5],
                    'response_payload' => ['status' => 'success'],
                    'paid_at' => $paidAt,
                ]);

                $payment->forceFill(['created_at' => $paidAt, 'updated_at' => $paidAt])->saveQuietly();
            }

            // An active policy becomes the vehicle's current one.
            if ($status === 'active' && $expiresAt->isFuture()) {
                $vehicle->forceFill(['active_policy_id' => $policy->id])->saveQuietly();
            }
        }
    }

    private function ensureClaims(AdminUser $admin): void
    {
        if (Claim::query()->where('claim_number', 'like', 'DEMO-CLM-%')->exists()) {
            return;
        }

        $policies = Policy::query()
            ->where('serial_number', 'like', 'DEMO-%')
            ->whereNotIn('status', ['revoked', 'cancelled'])
            ->orderBy('id')
            ->get();

        if ($policies->isEmpty()) {
            return;
        }

        $statuses = ['submitted', 'submitted', 'under_review', 'under_review', 'approved', 'approved', 'rejected', 'paid', 'paid', 'closed'];

        foreach ($statuses as $index => $status) {
            $policy = $policies[$index % $policies->count()];
            $incidentAt = now()->subDays(random_int(3, 90))->subHours(random_int(1, 20));
            $requested = round((float) $policy->price * (0.4 + ($index % 4) * 0.2), 2);

            $claim = Claim::query()->create([
                'claim_number' => 'DEMO-CLM-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'policy_id' => $policy->id,
                'user_id' => $policy->owner_id,
                'insurance_company_id' => $policy->insurance_company_id,
                'status' => $status,
                'incident_at' => $incidentAt,
                'incident_location' => collect(['طرابلس - شارع الجمهورية', 'بنغازي - شارع دبي', 'مصراتة - الطريق الساحلي', 'الزاوية - الطريق الدائري'])
                    ->random(),
                'description' => collect([
                    'حادث مروري بسيط أثناء السير، تضرر الصادم الأمامي.',
                    'اصطدام بالمركبة من الخلف عند إشارة المرور.',
                    'تلف جانب المركبة أثناء الوقوف في المرآب.',
                    'انزلاق على الطريق الممطر وتلف العجلات الأمامية.',
                ])->random(),
                'requested_amount' => $requested,
                'approved_amount' => in_array($status, ['approved', 'paid', 'closed'], true) ? round($requested * 0.8, 2) : null,
                'review_note' => match ($status) {
                    'rejected' => 'التلف لا يشمل الأخطار المشمولة بالوثيقة',
                    'approved', 'paid' => 'تمت الموافقة بعد معاينة المركبة',
                    'closed' => 'تم إغلاق الملف بعد صرف التعويض',
                    default => null,
                },
                'reviewed_by' => $status === 'submitted' ? null : $admin->id,
                'reviewed_at' => $status === 'submitted' ? null : $incidentAt->copy()->addDays(2),
                'paid_at' => in_array($status, ['paid', 'closed'], true) ? $incidentAt->copy()->addDays(6) : null,
            ]);

            $claim->forceFill(['created_at' => $incidentAt->copy()->addHours(3), 'updated_at' => $incidentAt->copy()->addDays(6)])->saveQuietly();
        }
    }

    private function ensureVerifications(Collection $officers): void
    {
        if (VerificationHistory::query()->where('device_id', 'DEMO-SEED')->exists()) {
            return;
        }

        $policies = Policy::query()->where('serial_number', 'like', 'DEMO-%')->with('vehicle')->get();

        if ($policies->isEmpty() || $officers->isEmpty()) {
            return;
        }

        $rows = [];

        for ($i = 0; $i < 130; $i++) {
            $policy = $policies[random_int(0, $policies->count() - 1)];
            $hasPolicy = random_int(1, 100) <= 82;
            $verifiedAt = now()->subDays(random_int(0, 13))->subMinutes(random_int(0, 1439));

            $rows[] = [
                'officer_id' => $officers[random_int(0, $officers->count() - 1)]->id,
                'policy_id' => $hasPolicy ? $policy->id : null,
                'serial_number' => $hasPolicy ? $policy->serial_number : 'DEMO-UNKNOWN-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'vehicle_plate' => $hasPolicy ? $policy->vehicle?->plate_number : null,
                'policy_status' => $hasPolicy ? $policy->computedStatus() : 'not_found',
                'verification_method' => $i % 4 === 0 ? 'qr' : 'serial',
                'verified_at' => $verifiedAt,
                'device_id' => 'DEMO-SEED',
                'metadata' => null,
            ];
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            VerificationHistory::query()->insert($chunk);
        }
    }

    private function ensureNotificationsAndActivity(Collection $customers): void
    {
        if (Notification::query()->where('type', 'like', 'demo.%')->exists()) {
            return;
        }

        $templates = [
            ['policy_issued', 'تم إصدار وثيقة تأمين جديدة', 'تمت إضافة وثيقة التأمين إلى حسابك بنجاح.'],
            ['payment_received', 'تم استلام الدفعة', 'تم تسجيل دفعة الفاتورة بنجاح.'],
            ['claim_update', 'تحديث حالة المطالبة', 'تم تحديث حالة مطالبتك، يمكنك مراجعتها الآن.'],
        ];

        foreach ($customers->take(10) as $index => $customer) {
            foreach ($templates as $offset => $template) {
                $createdAt = now()->subDays(random_int(1, 30))->subHours(random_int(0, 23));

                $notification = Notification::query()->create([
                    'user_id' => $customer->id,
                    'type' => 'demo.'.$template[0],
                    'title' => $template[1],
                    'body' => $template[2],
                    'is_read' => ($index + $offset) % 3 === 0,
                    'channel' => 'app',
                ]);

                $notification->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

                ActivityHistory::query()->create([
                    'user_id' => $customer->id,
                    'type' => $template[0],
                    'title' => $template[1],
                    'body' => $template[2],
                ]);
            }
        }
    }

    private function ensureAuditLogs(AdminUser $admin): void
    {
        if (AuditLog::query()->where('user_agent', 'DEMO-SEEDER')->exists()) {
            return;
        }

        $actions = [
            'company.created', 'company.updated', 'policy.issued', 'policy.revoked',
            'request.approved', 'request.rejected', 'claim.approved', 'claim.paid',
            'settings.updated', 'customer.status_changed', 'branch.created', 'plan.created',
        ];

        foreach ($actions as $index => $action) {
            AuditLog::query()->create([
                'actor_type' => 'admin',
                'actor_id' => $admin->id,
                'insurance_company_id' => InsuranceCompany::query()->value('id'),
                'action' => $action,
                'before' => $index % 2 === 0 ? ['status' => 'pending'] : null,
                'after' => ['status' => 'done'],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'DEMO-SEEDER',
                'created_at' => now()->subDays(random_int(0, 40))->subHours(random_int(0, 23)),
            ]);
        }
    }
}
