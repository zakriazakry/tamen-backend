<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\InsuranceCompany;
use App\Models\Invoice;
use App\Models\Policy;
use App\Models\User;
use App\Models\VerificationHistory;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function overview(Request $request)
    {
        $companyIds = $this->companyScope($request);

        $data = [
            'companies_active' => InsuranceCompany::query()->where('status', 'active')->count(),
            'customers' => User::query()->count(),
            'policies_active' => Policy::query()
                ->when($companyIds, fn ($q, $ids) => $q->whereIn('insurance_company_id', $ids))
                ->where('status', '!=', 'revoked')
                ->where('status', '!=', 'cancelled')
                ->where('expires_at', '>', now())
                ->count(),
            'policies_expiring_soon' => Policy::query()
                ->when($companyIds, fn ($q, $ids) => $q->whereIn('insurance_company_id', $ids))
                ->where('status', 'active')
                ->whereBetween('expires_at', [now(), now()->addDays(30)])
                ->count(),
            'requests_pending' => \App\Models\InsuranceRequest::query()
                ->when($companyIds, fn ($q, $ids) => $q->whereIn('insurance_company_id', $ids))
                ->where('status', 'pending_review')
                ->count(),
            'total_payments' => Invoice::query()
                ->when($companyIds, fn ($q, $ids) => $q->whereIn('insurance_company_id', $ids))
                ->where('status', 'paid')
                ->sum('amount'),
            'verifications_today' => VerificationHistory::query()
                ->whereDate('verified_at', today())
                ->count(),
        ];

        return ApiResponse::success($data);
    }

    public function charts(Request $request)
    {
        $companyIds = $this->companyScope($request);

        $policiesByMonth = Policy::query()
            ->when($companyIds, fn ($q, $ids) => $q->whereIn('insurance_company_id', $ids))
            ->whereNotNull('issued_at')
            ->get()
            ->groupBy(fn ($p) => $p->issued_at->format('Y-m'))
            ->map(fn ($group) => $group->count())
            ->sortKeys()
            ->take(12);

        $paymentsByMonth = Invoice::query()
            ->when($companyIds, fn ($q, $ids) => $q->whereIn('insurance_company_id', $ids))
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->get()
            ->groupBy(fn ($i) => $i->paid_at->format('Y-m'))
            ->map(fn ($group) => (float) $group->sum('amount'))
            ->sortKeys()
            ->take(12);

        $verificationsByDay = VerificationHistory::query()
            ->whereDate('verified_at', '>=', now()->subDays(14))
            ->get()
            ->groupBy(fn ($v) => $v->verified_at->format('Y-m-d'))
            ->map(fn ($group) => $group->count())
            ->sortKeys();

        return ApiResponse::success([
            'policies_by_month' => $policiesByMonth,
            'payments_by_month' => $paymentsByMonth,
            'verifications_by_day' => $verificationsByDay,
        ]);
    }

    private function companyScope(Request $request): ?array
    {
        /** @var \App\Models\AdminUser $admin */
        $admin = $request->user('admin');

        if ($admin->isSuperAdmin()) {
            return null;
        }

        return $admin->accessibleCompanyIds();
    }
}