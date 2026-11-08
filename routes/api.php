<?php

use App\Http\Controllers\Api\V1\Admin;
use App\Http\Controllers\Api\V1\Customer;
use App\Http\Controllers\Api\V1\Officer;
use App\Http\Controllers\Api\V1\VerifyController as PublicVerify;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // ---------------------------------------------------------------
    // Public
    // ---------------------------------------------------------------
    Route::get('verify/{serial}', [PublicVerify::class, 'show']);

    // ---------------------------------------------------------------
    // Customer
    // ---------------------------------------------------------------
    Route::prefix('customer')->group(function () {
        Route::post('auth/register', [Customer\AuthController::class, 'register']);
        Route::post('auth/login', [Customer\AuthController::class, 'login']);

        Route::middleware('customer')->group(function () {
            Route::post('auth/logout', [Customer\AuthController::class, 'logout']);
            Route::get('me', [Customer\AuthController::class, 'me']);
            Route::patch('me', [Customer\AuthController::class, 'update']);

            // Catalog
            Route::get('insurance-companies', [Customer\CatalogController::class, 'companies']);
            Route::get('insurance-companies/{company}', [Customer\CatalogController::class, 'company']);
            Route::get('insurance-companies/{company}/products', [Customer\CatalogController::class, 'products']);
            Route::get('products/{product}/plans', [Customer\CatalogController::class, 'plans']);
            Route::get('products/{product}/requirements', [Customer\CatalogController::class, 'requirements']);

            // Legacy plans list (backward compatible with current app)
            Route::get('plans', [Customer\PolicyController::class, 'plans']);

            // Vehicles
            Route::get('vehicles', [Customer\VehicleController::class, 'index']);
            Route::post('vehicles', [Customer\VehicleController::class, 'store']);
            Route::get('vehicles/{vehicle}', [Customer\VehicleController::class, 'show']);

            // Quotes
            Route::post('quotes', [Customer\QuoteController::class, 'store']);
            Route::get('quotes/{quote}', [Customer\QuoteController::class, 'show']);

            // Insurance requests
            Route::get('insurance-requests', [Customer\InsuranceRequestController::class, 'index']);
            Route::post('insurance-requests', [Customer\InsuranceRequestController::class, 'store']);
            Route::get('insurance-requests/{insuranceRequest}', [Customer\InsuranceRequestController::class, 'show']);
            Route::post('insurance-requests/{insuranceRequest}/documents', [Customer\InsuranceRequestController::class, 'uploadDocument']);
            Route::post('insurance-requests/{insuranceRequest}/submit', [Customer\InsuranceRequestController::class, 'submit']);
            Route::post('insurance-requests/{insuranceRequest}/cancel', [Customer\InsuranceRequestController::class, 'cancel']);

            // Payment
            Route::post('invoices/{invoice}/pay', [Customer\PaymentController::class, 'pay']);
            Route::get('payments/{payment}', [Customer\PaymentController::class, 'show']);

            // Policies
            Route::get('policies', [Customer\PolicyController::class, 'index']);
            Route::get('policies/vehicle/{vehicle}', [Customer\PolicyController::class, 'forVehicle']);
            Route::get('policies/{policy}/document', [Customer\PolicyController::class, 'document']);
            Route::get('policies/{policy}', [Customer\PolicyController::class, 'show']);
            Route::post('policies', [Customer\PolicyController::class, 'store']);

            // Claims
            Route::get('claims', [Customer\ClaimController::class, 'index']);
            Route::post('claims', [Customer\ClaimController::class, 'store']);
            Route::get('claims/{claim}', [Customer\ClaimController::class, 'show']);
            Route::post('claims/{claim}/documents', [Customer\ClaimController::class, 'uploadDocument']);
            Route::post('claims/{claim}/cancel', [Customer\ClaimController::class, 'cancel']);

            // Invoices
            Route::get('invoices', [Customer\InvoiceController::class, 'index']);

            // Notifications & activity
            Route::get('notifications', [Customer\NotificationController::class, 'index']);
            Route::get('notifications/unread-count', [Customer\NotificationController::class, 'unreadCount']);
            Route::patch('notifications/{notification}/read', [Customer\NotificationController::class, 'markRead']);
            Route::patch('notifications/read-all', [Customer\NotificationController::class, 'markAllRead']);
            Route::get('activity', [Customer\ActivityController::class, 'index']);

            // Wallet
            Route::get('wallet', [Customer\WalletController::class, 'show']);
            Route::post('wallet/recipient', [Customer\WalletController::class, 'recipient'])->middleware('throttle:10,1');
            Route::post('wallet/transfer', [Customer\WalletController::class, 'transfer'])->middleware('throttle:5,1');
            Route::get('wallet/transactions', [Customer\WalletController::class, 'transactions']);
            Route::post('wallet/recharge', [Customer\WalletController::class, 'recharge'])
                ->middleware('throttle:10,1');
        });
    });

    // ---------------------------------------------------------------
    // Officer
    // ---------------------------------------------------------------
    Route::prefix('officer')->group(function () {
        Route::post('auth/login', [Officer\AuthController::class, 'login']);

        Route::middleware('officer')->group(function () {
            Route::post('auth/logout', [Officer\AuthController::class, 'logout']);
            Route::get('me', [Officer\AuthController::class, 'me']);
            Route::post('verify', [Officer\VerifyController::class, 'verify']);
            Route::get('history', [Officer\HistoryController::class, 'index']);
            Route::get('stats', [Officer\StatsController::class, 'index']);
        });
    });

    // ---------------------------------------------------------------
    // Admin
    // ---------------------------------------------------------------
    Route::prefix('admin')->group(function () {
        Route::post('auth/login', [Admin\AuthController::class, 'login']);

        Route::middleware('admin')->group(function () {

            // Profile — every authenticated admin
            Route::post('auth/logout', [Admin\AuthController::class, 'logout']);
            Route::get('me', [Admin\AuthController::class, 'me']);

            // Dashboard — platform admins see every company, company staff see their own
            Route::get('dashboard/overview', [Admin\DashboardController::class, 'overview'])
                ->middleware('admin.permission:system.dashboard.view,company.profile.view');
            Route::get('dashboard/charts', [Admin\DashboardController::class, 'charts'])
                ->middleware('admin.permission:system.dashboard.view,company.profile.view');

            // Roles — system admins see every role, company staff only company roles
            Route::get('roles', [Admin\RoleController::class, 'index'])
                ->middleware('admin.permission:system.roles.manage,company.staff.manage');

            // Companies
            Route::get('companies', [Admin\CompanyController::class, 'index'])
                ->middleware('admin.permission:system.companies.view,company.profile.view');
            Route::post('companies', [Admin\CompanyController::class, 'store'])
                ->middleware('admin.system:system.companies.manage');

            // Company profile — a company admin may edit its own record, but
            // suspending or deleting a company stays platform-only.
            Route::middleware('admin.company')->group(function () {
                Route::get('companies/{company}', [Admin\CompanyController::class, 'show'])
                    ->middleware('admin.permission:system.companies.view,company.profile.view');
                Route::patch('companies/{company}', [Admin\CompanyController::class, 'update'])
                    ->middleware('admin.permission:system.companies.manage,company.profile.manage');
                Route::post('companies/{company}/logo', [Admin\CompanyController::class, 'uploadLogo'])
                    ->middleware('admin.permission:system.companies.manage,company.profile.manage');
            });
            Route::patch('companies/{company}/status', [Admin\CompanyController::class, 'updateStatus'])
                ->middleware('admin.system:system.companies.manage');
            Route::delete('companies/{company}', [Admin\CompanyController::class, 'destroy'])
                ->middleware('admin.system:system.companies.manage');

            // Branches
            Route::middleware('admin.company')->group(function () {
                Route::get('companies/{company}/branches', [Admin\BranchController::class, 'index'])
                    ->middleware('admin.permission:system.companies.view,company.branches.view');
                Route::post('companies/{company}/branches', [Admin\BranchController::class, 'store'])
                    ->middleware('admin.permission:system.companies.manage,company.branches.manage');
            });
            Route::patch('branches/{branch}', [Admin\BranchController::class, 'update'])
                ->middleware('admin.permission:system.companies.manage,company.branches.manage');
            Route::delete('branches/{branch}', [Admin\BranchController::class, 'destroy'])
                ->middleware('admin.permission:system.companies.manage,company.branches.manage');

            // Staff
            Route::middleware('admin.company')->group(function () {
                Route::get('companies/{company}/staff', [Admin\StaffController::class, 'index'])
                    ->middleware('admin.permission:system.companies.view,company.staff.view');
                Route::post('companies/{company}/staff', [Admin\StaffController::class, 'store'])
                    ->middleware('admin.permission:system.staff.manage,company.staff.manage');
            });
            Route::patch('staff/{staff}', [Admin\StaffController::class, 'update'])
                ->middleware('admin.permission:system.staff.manage,company.staff.manage');
            Route::patch('staff/{staff}/roles', [Admin\StaffController::class, 'updateRoles'])
                ->middleware('admin.permission:system.staff.manage,company.staff.manage');
            Route::patch('staff/{staff}/status', [Admin\StaffController::class, 'updateStatus'])
                ->middleware('admin.permission:system.staff.manage,company.staff.manage');

            // Products / Plans / Pricing / Requirements
            Route::middleware('admin.company')->group(function () {
                Route::get('companies/{company}/products', [Admin\ProductController::class, 'index'])
                    ->middleware('admin.permission:system.plans.view,company.plans.view');
                Route::post('companies/{company}/products', [Admin\ProductController::class, 'store'])
                    ->middleware('admin.permission:system.plans.manage,company.plans.manage');
            });
            Route::get('products/{product}', [Admin\ProductController::class, 'show'])
                ->middleware('admin.permission:system.plans.view,company.plans.view');
            Route::patch('products/{product}', [Admin\ProductController::class, 'update'])
                ->middleware('admin.permission:system.plans.manage,company.plans.manage');
            Route::delete('products/{product}', [Admin\ProductController::class, 'destroy'])
                ->middleware('admin.permission:system.plans.manage,company.plans.manage');

            Route::get('products/{product}/plans', [Admin\PlanController::class, 'index'])
                ->middleware('admin.permission:system.plans.view,company.plans.view');
            Route::post('products/{product}/plans', [Admin\PlanController::class, 'store'])
                ->middleware('admin.permission:system.plans.manage,company.plans.manage');
            Route::patch('plans/{plan}', [Admin\PlanController::class, 'update'])
                ->middleware('admin.permission:system.plans.manage,company.plans.manage');
            Route::delete('plans/{plan}', [Admin\PlanController::class, 'destroy'])
                ->middleware('admin.permission:system.plans.manage,company.plans.manage');

            Route::get('plans/{plan}/pricing-rules', [Admin\PricingRuleController::class, 'index'])
                ->middleware('admin.permission:system.plans.view,company.plans.view');
            Route::post('plans/{plan}/pricing-rules', [Admin\PricingRuleController::class, 'store'])
                ->middleware('admin.permission:system.plans.manage,company.plans.manage');
            Route::patch('pricing-rules/{rule}', [Admin\PricingRuleController::class, 'update'])
                ->middleware('admin.permission:system.plans.manage,company.plans.manage');
            Route::delete('pricing-rules/{rule}', [Admin\PricingRuleController::class, 'destroy'])
                ->middleware('admin.permission:system.plans.manage,company.plans.manage');

            Route::get('products/{product}/requirements', [Admin\RequirementController::class, 'index'])
                ->middleware('admin.permission:system.plans.view,company.plans.view');
            Route::post('products/{product}/requirements', [Admin\RequirementController::class, 'store'])
                ->middleware('admin.permission:system.plans.manage,company.plans.manage');
            Route::patch('requirements/{requirement}', [Admin\RequirementController::class, 'update'])
                ->middleware('admin.permission:system.plans.manage,company.plans.manage');
            Route::delete('requirements/{requirement}', [Admin\RequirementController::class, 'destroy'])
                ->middleware('admin.permission:system.plans.manage,company.plans.manage');

            // Insurance requests
            Route::get('insurance-requests', [Admin\InsuranceRequestController::class, 'index'])
                ->middleware('admin.permission:system.reports.view,company.requests.view');
            Route::get('insurance-requests/{insuranceRequest}', [Admin\InsuranceRequestController::class, 'show'])
                ->middleware('admin.permission:system.reports.view,company.requests.view');
            Route::post('insurance-requests/{insuranceRequest}/approve', [Admin\InsuranceRequestController::class, 'approve'])
                ->middleware('admin.permission:company.requests.review');
            Route::post('insurance-requests/{insuranceRequest}/reject', [Admin\InsuranceRequestController::class, 'reject'])
                ->middleware('admin.permission:company.requests.review');
            Route::post('insurance-requests/{insuranceRequest}/issue', [Admin\InsuranceRequestController::class, 'issue'])
                ->middleware('admin.permission:company.policies.issue');

            // Policies
            Route::get('policies', [Admin\PolicyController::class, 'index'])
                ->middleware('admin.permission:system.reports.view,company.policies.view');
            Route::get('policies/{policy}', [Admin\PolicyController::class, 'show'])
                ->middleware('admin.permission:system.reports.view,company.policies.view');
            Route::get('policies/{policy}/document', [Admin\PolicyController::class, 'document'])
                ->middleware('admin.permission:system.reports.view,company.policies.view');
            Route::post('policies/{policy}/revoke', [Admin\PolicyController::class, 'revoke'])
                ->middleware('admin.permission:company.policies.revoke');
            Route::post('policies/{policy}/cancel', [Admin\PolicyController::class, 'cancel'])
                ->middleware('admin.permission:company.policies.revoke');

            // Billing
            Route::get('invoices', [Admin\BillingController::class, 'invoices'])
                ->middleware('admin.permission:system.billing.view,company.billing.view');
            Route::get('payments', [Admin\BillingController::class, 'payments'])
                ->middleware('admin.permission:system.billing.view,company.billing.view');
            Route::get('payment-webhooks', [Admin\BillingController::class, 'webhooks'])
                ->middleware('admin.system:system.billing.view');

            // Wallet & recharge cards — platform only
            Route::get('wallet/statistics', [Admin\WalletController::class, 'statistics'])
                ->middleware('admin.system:system.wallets.view');
            Route::get('wallet/transactions', [Admin\WalletController::class, 'transactions'])
                ->middleware('admin.system:system.wallets.view');
            Route::get('wallet/cards/batches', [Admin\WalletController::class, 'batches'])
                ->middleware('admin.system:system.wallets.view');
            Route::post('wallet/cards/batches', [Admin\WalletController::class, 'storeBatch'])
                ->middleware('admin.system:system.wallets.manage');
            Route::get('wallet/cards/batches/{batch}', [Admin\WalletController::class, 'showBatch'])
                ->middleware('admin.system:system.wallets.view');
            Route::get('wallet/cards/batches/{batch}/export/txt', [Admin\WalletController::class, 'exportTxt'])
                ->middleware('admin.system:system.wallets.export');
            Route::get('wallet/cards/batches/{batch}/export/pdf', [Admin\WalletController::class, 'exportPdf'])
                ->middleware('admin.system:system.wallets.export');
            Route::post('wallet/cards/{card}/disable', [Admin\WalletController::class, 'disableCard'])
                ->middleware('admin.system:system.wallets.manage');

            // Customers — platform only, company staff have no customer/vehicle pages
            Route::get('customers', [Admin\CustomerController::class, 'index'])
                ->middleware('admin.system:system.customers.view');
            Route::get('customers/{user}', [Admin\CustomerController::class, 'show'])
                ->middleware('admin.system:system.customers.view');
            Route::patch('customers/{user}/status', [Admin\CustomerController::class, 'updateStatus'])
                ->middleware('admin.system:system.customers.manage');

            // Vehicles (cars) — platform only
            Route::get('vehicles', [Admin\VehicleController::class, 'index'])
                ->middleware('admin.system:system.vehicles.view');
            Route::get('vehicles/{vehicle}', [Admin\VehicleController::class, 'show'])
                ->middleware('admin.system:system.vehicles.view');

            // Officers — platform only, the field force is not company-scoped
            Route::get('officers', [Admin\OfficerController::class, 'index'])
                ->middleware('admin.system:system.officers.view');
            Route::post('officers', [Admin\OfficerController::class, 'store'])
                ->middleware('admin.system:system.officers.manage');
            Route::patch('officers/{officer}', [Admin\OfficerController::class, 'update'])
                ->middleware('admin.system:system.officers.manage');
            Route::patch('officers/{officer}/status', [Admin\OfficerController::class, 'updateStatus'])
                ->middleware('admin.system:system.officers.manage');

            // Claims
            Route::get('claims', [Admin\ClaimController::class, 'index'])
                ->middleware('admin.permission:system.reports.view,company.claims.view');
            Route::get('claims/{claim}', [Admin\ClaimController::class, 'show'])
                ->middleware('admin.permission:system.reports.view,company.claims.view');
            Route::post('claims/{claim}/review', [Admin\ClaimController::class, 'review'])
                ->middleware('admin.permission:company.claims.manage');
            Route::post('claims/{claim}/approve', [Admin\ClaimController::class, 'approve'])
                ->middleware('admin.permission:company.claims.manage');
            Route::post('claims/{claim}/reject', [Admin\ClaimController::class, 'reject'])
                ->middleware('admin.permission:company.claims.manage');
            Route::post('claims/{claim}/pay', [Admin\ClaimController::class, 'pay'])
                ->middleware('admin.permission:company.claims.manage');
            Route::post('claims/{claim}/close', [Admin\ClaimController::class, 'close'])
                ->middleware('admin.permission:company.claims.manage');

            // System settings — platform only
            Route::get('settings', [Admin\SettingController::class, 'index'])
                ->middleware('admin.system:system.settings.view');
            Route::patch('settings', [Admin\SettingController::class, 'update'])
                ->middleware('admin.system:system.settings.manage');

            // Audit log — platform only
            Route::get('audit-logs', [Admin\AuditLogController::class, 'index'])
                ->middleware('admin.system:system.audit.view');

            // Reports
            Route::get('reports/policies', [Admin\ReportController::class, 'policies'])
                ->middleware('admin.permission:system.reports.view,company.reports.view');
            Route::get('reports/payments', [Admin\ReportController::class, 'payments'])
                ->middleware('admin.permission:system.reports.view,company.reports.view');
            Route::get('reports/companies', [Admin\ReportController::class, 'companies'])
                ->middleware('admin.system:system.reports.view');
            Route::get('reports/verifications', [Admin\ReportController::class, 'verifications'])
                ->middleware('admin.system:system.reports.view');
        });
    });
});
