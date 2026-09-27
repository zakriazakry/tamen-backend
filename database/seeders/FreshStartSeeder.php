<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use App\Models\InsuranceCompany;
use App\Models\Officer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Minimal clean start: exactly five accounts and one company.
 *
 * No policies, invoices, payments, claims, requests, vehicles,
 * notifications, audit logs or catalog rows are created.
 */
class FreshStartSeeder extends Seeder
{
    public const PASSWORD_ADMIN = 'Admin@1234';

    public const PASSWORD_STAFF = 'Staff@1234';

    public const PASSWORD_CUSTOMER = 'User@1234';

    public const PASSWORD_OFFICER = 'Officer@1234';

    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $admin = $this->createAdmin();
        $company = $this->createCompany($admin);
        $staff = $this->createStaff($company);
        $customer = $this->createCustomer();
        $officer = $this->createOfficer();

        $this->printCredentials(compact('admin', 'company', 'staff', 'customer', 'officer'));
    }

    private function createAdmin(): AdminUser
    {
        $admin = AdminUser::query()->updateOrCreate(
            ['email' => 'admin@tamen.ly'],
            [
                'name' => 'مدير النظام',
                'phone' => '0910000001',
                'password' => self::PASSWORD_ADMIN,
                'is_active' => true,
            ]
        );

        $role = Role::query()->where('name', 'super_admin')->value('id');

        if ($role) {
            $admin->roles()->syncWithoutDetaching([$role => ['insurance_company_id' => null]]);
        }

        return $admin;
    }

    private function createCompany(AdminUser $admin): InsuranceCompany
    {
        return InsuranceCompany::query()->updateOrCreate(
            ['code' => 'TAMEN'],
            [
                'name_ar' => 'شركة تامين للتأمين',
                'name_en' => 'Tamen Insurance',
                'legal_name' => 'شركة تامين للتأمين المساهمة',
                'phone' => '0214440001',
                'email' => 'info@tamen.ly',
                'website' => 'tamen.ly',
                'address' => 'طرابلس - شارع الجمهورية',
                'status' => 'active',
                'policy_prefix' => 'TAM',
                'serial_prefix' => 'TAM',
                'auto_issue_enabled' => true,
                'created_by' => $admin->id,
            ]
        );
    }

    private function createStaff(InsuranceCompany $company): AdminUser
    {
        $staff = AdminUser::query()->updateOrCreate(
            ['email' => 'staff@tamen.ly'],
            [
                'name' => 'موظف شركة تامين',
                'phone' => '0910000002',
                'password' => self::PASSWORD_STAFF,
                'is_active' => true,
            ]
        );

        $company->adminUsers()->syncWithoutDetaching([$staff->id => ['is_primary' => true]]);

        $role = Role::query()->where('name', 'company_admin')->value('id');

        if ($role) {
            $staff->roles()->syncWithoutDetaching([$role => ['insurance_company_id' => $company->id]]);
        }

        return $staff;
    }

    private function createCustomer(): User
    {
        return User::query()->updateOrCreate(
            ['national_id' => '119900000001'],
            [
                'name' => 'عميل تامن',
                'phone' => '0910000003',
                'email' => 'customer@tamen.ly',
                'password' => self::PASSWORD_CUSTOMER,
                'status' => 'active',
                'phone_verified_at' => now(),
            ]
        );
    }

    private function createOfficer(): Officer
    {
        return Officer::query()->updateOrCreate(
            ['service_number' => 'OFFICER-001'],
            [
                'name' => 'ضابط تامن',
                'station' => 'طرابلس',
                'phone' => '0910000004',
                'password' => self::PASSWORD_OFFICER,
                'is_active' => true,
            ]
        );
    }

    private function printCredentials(array $rows): void
    {
        $command = $this->command;

        if (! $command) {
            return;
        }

        $command->newLine();
        $command->info('================ بيانات الدخول ================');
        $command->line('');
        $command->line('1) مدير النظام (Admin)');
        $command->line('   Endpoint : POST /api/v1/admin/auth/login');
        $command->line('   email    : '.$rows['admin']->email);
        $command->line('   password : '.self::PASSWORD_ADMIN);
        $command->line('');
        $command->line('2) موظف الشركة (Staff)');
        $command->line('   Endpoint : POST /api/v1/admin/auth/login');
        $command->line('   email    : '.$rows['staff']->email);
        $command->line('   password : '.self::PASSWORD_STAFF);
        $command->line('   company  : '.$rows['company']->name_ar.' (id='.$rows['company']->id.')');
        $command->line('');
        $command->line('3) العميل (Customer)');
        $command->line('   Endpoint : POST /api/v1/customer/auth/login');
        $command->line('   phone    : '.$rows['customer']->phone);
        $command->line('   email    : '.$rows['customer']->email);
        $command->line('   password : '.self::PASSWORD_CUSTOMER);
        $command->line('');
        $command->line('4) الضابط (Officer)');
        $command->line('   Endpoint : POST /api/v1/officer/auth/login');
        $command->line('   number   : '.$rows['officer']->service_number);
        $command->line('   password : '.self::PASSWORD_OFFICER);
        $command->line('');
        $command->info('===============================================');
        $command->newLine();
    }
}
