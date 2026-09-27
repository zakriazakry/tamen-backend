<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\BranchStoreRequest;
use App\Http\Resources\Api\V1\BranchResource;
use App\Models\InsuranceCompany;
use App\Models\InsuranceCompanyBranch;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    use FiltersRequests, GuardsCompanyAccess;

    public function __construct(private NotificationService $notify) {}

    public function index(Request $request, InsuranceCompany $company)
    {
        $query = $company->branches()->getQuery();

        $this->applyFilters($query, $request, ['name', 'code', 'city']);

        $branches = $query->paginate($this->perPage($request));

        return ApiResponse::success(
            BranchResource::collection($branches->items()),
            null,
            ApiResponse::meta($branches->currentPage(), $branches->perPage(), $branches->lastPage(), $branches->total())
        );
    }

    public function store(BranchStoreRequest $request, InsuranceCompany $company)
    {
        $branch = $company->branches()->create($request->validated());

        $this->notify->audit('branch.created', $branch, null, $branch->toArray(), $company->id);

        return ApiResponse::created(new BranchResource($branch), 'تم إنشاء الفرع بنجاح');
    }

    public function update(BranchStoreRequest $request, InsuranceCompanyBranch $branch)
    {
        $denied = $this->ensureCompanyAccess($request, $branch->insurance_company_id);

        if ($denied) {
            return $denied;
        }

        $before = $branch->toArray();
        $branch->update($request->validated());

        $this->notify->audit('branch.updated', $branch, $before, $branch->toArray(), $branch->insurance_company_id);

        return ApiResponse::success(new BranchResource($branch), 'تم تحديث الفرع');
    }

    public function destroy(Request $request, InsuranceCompanyBranch $branch)
    {
        $companyId = $branch->insurance_company_id;

        $denied = $this->ensureCompanyAccess($request, $companyId);

        if ($denied) {
            return $denied;
        }

        $this->notify->audit('branch.deleted', $branch, $branch->toArray(), null, $companyId);

        $branch->delete();

        return ApiResponse::success(null, 'تم حذف الفرع');
    }
}