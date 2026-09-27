<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\InsuranceCompany;
use App\Models\Invoice;
use App\Models\Policy;
use App\Models\VerificationHistory;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    use FiltersRequests;

    public function policies(Request $request)
    {
        $admin = $request->user('admin');
        $companyIds = $admin->isSystemAdmin() ? null : $admin->accessibleCompanyIds();

        $query = Policy::query()
            ->with(['company', 'plan'])
            ->select(['policies.*', 'insurance_companies.name_ar as company_name'])
            ->join('insurance_companies', 'insurance_companies.id', '=', 'policies.insurance_company_id');

        if ($companyIds !== null) {
            $query->whereIn('policies.insurance_company_id', $companyIds);
        }

        $this->applyFilters($query, $request, ['policies.policy_number', 'policies.serial_number']);

        $items = $query->orderByDesc('policies.created_at')->paginate($this->perPage($request));

        return ApiResponse::success(
            $items->items(),
            null,
            ApiResponse::meta($items->currentPage(), $items->perPage(), $items->lastPage(), $items->total())
        );
    }

    public function payments(Request $request)
    {
        $admin = $request->user('admin');
        $companyIds = $admin->isSystemAdmin() ? null : $admin->accessibleCompanyIds();

        $query = Invoice::query()
            ->with(['company', 'user'])
            ->where('status', 'paid');

        if ($companyIds !== null) {
            $query->whereIn('insurance_company_id', $companyIds);
        }

        $this->applyFilters($query, $request, ['invoice_number']);

        $items = $query->orderByDesc('paid_at')->paginate($this->perPage($request));

        $summary = [
            'total_amount' => (float) Invoice::query()
                ->when($companyIds, fn ($q, $ids) => $q->whereIn('insurance_company_id', $ids))
                ->where('status', 'paid')
                ->sum('amount'),
            'paid_count' => Invoice::query()
                ->when($companyIds, fn ($q, $ids) => $q->whereIn('insurance_company_id', $ids))
                ->where('status', 'paid')
                ->count(),
        ];

        return ApiResponse::success(
            $items->items(),
            null,
            ApiResponse::meta($items->currentPage(), $items->perPage(), $items->lastPage(), $items->total()) + ['summary' => $summary]
        );
    }

    public function companies(Request $request)
    {
        $query = InsuranceCompany::query()
            ->withCount(['policies', 'branches'])
            ->withSum('policies', 'price');

        $this->applyFilters($query, $request, ['name_ar', 'code']);

        $items = $query->paginate($this->perPage($request));

        return ApiResponse::success(
            $items->items(),
            null,
            ApiResponse::meta($items->currentPage(), $items->perPage(), $items->lastPage(), $items->total())
        );
    }

    public function verifications(Request $request)
    {
        $query = VerificationHistory::query()->with('officer');

        if ($request->filled('date_from')) {
            $query->whereDate('verified_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('verified_at', '<=', $request->date_to);
        }

        if ($request->filled('policy_status')) {
            $query->where('policy_status', $request->policy_status);
        }

        $items = $query->orderByDesc('verified_at')->paginate($this->perPage($request));

        return ApiResponse::success(
            $items->items(),
            null,
            ApiResponse::meta($items->currentPage(), $items->perPage(), $items->lastPage(), $items->total())
        );
    }
}