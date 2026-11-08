<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\Claim;
use App\Models\InsuranceCompany;
use App\Models\InsuranceRequest;
use App\Models\Invoice;
use App\Models\Policy;
use App\Models\Setting;
use App\Models\User;
use App\Models\VerificationHistory;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    /** Seconds the dashboard payloads are cached to avoid hammering a remote DB. */
    private const CACHE_TTL = 60;

    public function overview(Request $request)
    {
        $companyIds = $this->companyScope($request);
        $cacheKey = $this->cacheKey('overview', $request, $companyIds);

        if ($request->boolean('refresh')) {
            Cache::forget($cacheKey);
        }

        $data = Cache::remember($cacheKey, self::CACHE_TTL, fn () => $this->buildOverview($companyIds));

        return ApiResponse::success($data);
    }

    public function charts(Request $request)
    {
        $companyIds = $this->companyScope($request);
        $cacheKey = $this->cacheKey('charts', $request, $companyIds);

        if ($request->boolean('refresh')) {
            Cache::forget($cacheKey);
        }

        $data = Cache::remember($cacheKey, self::CACHE_TTL, fn () => $this->buildCharts($companyIds));

        return ApiResponse::success($data);
    }

    // -----------------------------------------------------------------
    // Builders
    // -----------------------------------------------------------------

    private function buildOverview(?array $companyIds): array
    {
        $now = now();
        $monthStart = $now->copy()->startOfMonth();
        $lastMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $monthEnd = $monthStart->copy()->subSecond();

        $policies = $this->policies($companyIds)->selectRaw(
            "COUNT(*) as total,
             SUM(CASE WHEN status NOT IN ('revoked','cancelled') AND expires_at > ? THEN 1 ELSE 0 END) as active_count,
             SUM(CASE WHEN status NOT IN ('revoked','cancelled') AND expires_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as expiring_soon,
             SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as this_month,
             SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) as last_month",
            [$now, $now, $now->copy()->addDays(Policy::RENEWAL_WARNING_DAYS), $monthStart, $lastMonthStart, $monthStart]
        )->first();

        $requests = $this->requests($companyIds)->selectRaw(
            "COUNT(*) as total,
             SUM(CASE WHEN status = 'pending_review' THEN 1 ELSE 0 END) as pending,
             SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as this_month,
             SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) as last_month",
            [$monthStart, $lastMonthStart, $monthStart]
        )->first();

        $claims = $this->claims($companyIds)->selectRaw(
            "COUNT(*) as total,
             SUM(CASE WHEN status IN ('submitted','under_review') THEN 1 ELSE 0 END) as open_count"
        )->first();

        $invoices = $this->invoices($companyIds)->selectRaw(
            "COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) as total_paid,
             COALESCE(SUM(CASE WHEN status = 'paid' AND paid_at >= ? THEN amount ELSE 0 END), 0) as this_month,
             COALESCE(SUM(CASE WHEN status = 'paid' AND paid_at >= ? AND paid_at < ? THEN amount ELSE 0 END), 0) as last_month",
            [$monthStart, $lastMonthStart, $monthStart]
        )->first();

        $customers = User::query()->when($companyIds !== null, function ($q) use ($companyIds) {
            $q->where(function ($q) use ($companyIds) {
                $q->whereHas('insuranceRequests', fn ($q) => $q->whereIn('insurance_company_id', $companyIds))
                    ->orWhereHas('policies', fn ($q) => $q->whereIn('insurance_company_id', $companyIds));
            });
        })->selectRaw(
            'COUNT(*) as total,
             SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as this_month,
             SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) as last_month',
            [$monthStart, $lastMonthStart, $monthStart]
        )->first();

        $verifications = $this->verifications($companyIds)->selectRaw(
            'SUM(CASE WHEN verified_at >= ? THEN 1 ELSE 0 END) as today,
             SUM(CASE WHEN verified_at >= ? THEN 1 ELSE 0 END) as this_month,
             SUM(CASE WHEN verified_at >= ? AND verified_at < ? THEN 1 ELSE 0 END) as last_month',
            [$now->copy()->startOfDay(), $monthStart, $lastMonthStart, $monthStart]
        )->first();

        $revenueThisMonth = (float) $invoices->this_month;
        $revenueLastMonth = (float) $invoices->last_month;
        $monthlyTarget = $companyIds === null ? (float) Setting::get('monthly_target', 0) : 0;

        return [
            'companies_active' => InsuranceCompany::query()->when($companyIds !== null, fn ($q) => $q->whereIn('id', $companyIds))->where('status', 'active')->count(),
            'companies_total' => InsuranceCompany::query()->when($companyIds !== null, fn ($q) => $q->whereIn('id', $companyIds))->count(),
            'customers' => (int) $customers->total,
            'customers_new_this_month' => (int) $customers->this_month,
            'policies_active' => (int) $policies->active_count,
            'policies_total' => (int) $policies->total,
            'policies_expiring_soon' => (int) $policies->expiring_soon,
            'requests_pending' => (int) $requests->pending,
            'requests_total' => (int) $requests->total,
            'requests_this_month' => (int) $requests->this_month,
            'claims_open' => (int) $claims->open_count,
            'claims_total' => (int) $claims->total,
            'total_payments' => (float) $invoices->total_paid,
            'revenue_this_month' => $revenueThisMonth,
            'revenue_last_month' => $revenueLastMonth,
            'verifications_today' => (int) $verifications->today,
            'verifications_this_month' => (int) $verifications->this_month,
            'monthly_target' => $monthlyTarget,
            'target_progress' => $monthlyTarget > 0
                ? (int) min(100, round(($revenueThisMonth / $monthlyTarget) * 100))
                : 0,
            'growth' => [
                'policies' => $this->growth((int) $policies->this_month, (int) $policies->last_month),
                'requests' => $this->growth((int) $requests->this_month, (int) $requests->last_month),
                'customers' => $this->growth((int) $customers->this_month, (int) $customers->last_month),
                'payments' => $this->growth($revenueThisMonth, $revenueLastMonth),
                'verifications' => $this->growth((int) $verifications->this_month, (int) $verifications->last_month),
            ],
            'top_companies' => $this->topCompanies($companyIds),
            'recent_requests' => $this->recentRequests($companyIds),
            'recent_claims' => $this->recentClaims($companyIds),
        ];
    }

    private function buildCharts(?array $companyIds): array
    {
        $monthKeys = collect(range(11, 0))
            ->map(fn (int $back) => now()->subMonthsNoOverflow($back)->format('Y-m'));

        $windowStart = now()->subMonthsNoOverflow(11)->startOfMonth();

        $policies = $this->policies($companyIds)
            ->whereNotNull('issued_at')
            ->where('issued_at', '>=', $windowStart)
            ->pluck('issued_at');

        $payments = $this->invoices($companyIds)
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $windowStart)
            ->get(['paid_at', 'amount']);

        $requests = $this->requests($companyIds)
            ->where('created_at', '>=', $windowStart)
            ->pluck('created_at');

        $verifications = $this->verifications($companyIds)
            ->where('verified_at', '>=', now()->subDays(13)->startOfDay())
            ->pluck('verified_at');

        return [
            'policies_by_month' => $this->fillKeys(
                $policies->groupBy(fn (Carbon $date) => $date->format('Y-m'))->map->count(),
                $monthKeys
            ),
            'payments_by_month' => $this->fillKeys(
                $payments->groupBy(fn (Invoice $invoice) => $invoice->paid_at->format('Y-m'))
                    ->map(fn (Collection $group) => round((float) $group->sum('amount'), 2)),
                $monthKeys
            ),
            'requests_by_month' => $this->fillKeys(
                $requests->groupBy(fn (Carbon $date) => $date->format('Y-m'))->map->count(),
                $monthKeys
            ),
            'verifications_by_day' => $this->fillKeys(
                $verifications->groupBy(fn (Carbon $date) => $date->format('Y-m-d'))->map->count(),
                collect(range(13, 0))->map(fn (int $back) => now()->subDays($back)->format('Y-m-d'))
            ),
            'claims_by_status' => $this->claims($companyIds)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
        ];
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    private function verifications(?array $companyIds): Builder
    {
        return VerificationHistory::query()->when($companyIds !== null, fn ($q) => $q->whereHas(
            'policy', fn ($q) => $q->whereIn('insurance_company_id', $companyIds)
        ));
    }

    private function policies(?array $companyIds): Builder
    {
        return Policy::query()->when($companyIds !== null, fn ($q) => $q->whereIn('insurance_company_id', $companyIds));
    }

    private function invoices(?array $companyIds): Builder
    {
        return Invoice::query()->when($companyIds !== null, fn ($q) => $q->whereIn('insurance_company_id', $companyIds));
    }

    private function requests(?array $companyIds): Builder
    {
        return InsuranceRequest::query()->when($companyIds !== null, fn ($q) => $q->whereIn('insurance_company_id', $companyIds));
    }

    private function claims(?array $companyIds): Builder
    {
        return Claim::query()->when($companyIds !== null, fn ($q) => $q->whereIn('insurance_company_id', $companyIds));
    }

    /**
     * Fill every key of $keys with 0 when the grouped data has no entry.
     */
    private function fillKeys(Collection $data, Collection $keys): array
    {
        return $keys->mapWithKeys(fn (string $key) => [$key => $data->get($key, 0)])->all();
    }

    private function growth(float|int $current, float|int $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        $percent = (($current - $previous) / $previous) * 100;

        return round($percent, 1);
    }

    /**
     * Top companies by active policies, used by the dashboard distribution card.
     */
    private function topCompanies(?array $companyIds): array
    {
        $companies = InsuranceCompany::query()
            ->when($companyIds !== null, fn ($q) => $q->whereIn('id', $companyIds))
            ->withCount(['policies as active_policies_count' => function (Builder $q) {
                $q->whereNotIn('status', ['revoked', 'cancelled'])->where('expires_at', '>', now());
            }])
            ->orderByDesc('active_policies_count')
            ->take(12)
            ->get(['id', 'name_ar', 'logo_path'])
            ->filter(fn (InsuranceCompany $company) => $company->active_policies_count > 0)
            ->take(5)
            ->values();

        $total = max(1, $this->policies($companyIds)->whereNotIn('status', ['revoked', 'cancelled'])->where('expires_at', '>', now())->count());

        return $companies->map(fn (InsuranceCompany $company) => [
            'id' => $company->id,
            'name' => $company->name_ar,
            'logo_url' => $company->logo_url,
            'count' => (int) $company->active_policies_count,
            'percent' => (int) round(($company->active_policies_count / $total) * 100),
        ])->all();
    }

    private function recentRequests(?array $companyIds): array
    {
        return $this->requests($companyIds)
            ->with(['company:id,name_ar', 'user:id,name,phone', 'plan:id,name_ar,base_price', 'vehicle:id,make,model,plate_number'])
            ->orderByDesc('created_at')
            ->take(6)
            ->get()
            ->map(fn (InsuranceRequest $request) => [
                'id' => $request->id,
                'request_number' => $request->request_number,
                'status' => $request->status,
                'customer_name' => $request->user?->name,
                'customer_phone' => $request->user?->phone,
                'company_name' => $request->company?->name_ar,
                'plan_name' => $request->plan?->name_ar,
                'vehicle' => $request->vehicle
                    ? (trim($request->vehicle->make.' '.$request->vehicle->model) ?: $request->vehicle->plate_number)
                    : null,
                'plate_number' => $request->vehicle?->plate_number,
                'price' => (float) ($request->plan?->base_price ?? 0),
                'created_at' => $request->created_at?->toIso8601String(),
            ])->all();
    }

    private function recentClaims(?array $companyIds): array
    {
        return $this->claims($companyIds)
            ->with(['company:id,name_ar', 'user:id,name'])
            ->orderByDesc('created_at')
            ->take(5)
            ->get()
            ->map(fn (Claim $claim) => [
                'id' => $claim->id,
                'claim_number' => $claim->claim_number,
                'status' => $claim->status,
                'customer_name' => $claim->user?->name,
                'company_name' => $claim->company?->name_ar,
                'requested_amount' => $claim->requested_amount,
                'approved_amount' => $claim->approved_amount,
                'created_at' => $claim->created_at?->toIso8601String(),
            ])->all();
    }

    private function cacheKey(string $type, Request $request, ?array $companyIds): string
    {
        $scope = $companyIds === null
            ? 'all'
            : md5(implode(',', $companyIds));

        return "dashboard:v2:{$type}:{$scope}";
    }

    private function companyScope(Request $request): ?array
    {
        /** @var AdminUser $admin */
        $admin = $request->user('admin');

        if ($admin->isSystemAdmin()) {
            return null;
        }

        return $admin->accessibleCompanyIds();
    }
}
