<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\PlanStoreRequest;
use App\Http\Resources\Api\V1\PlanResource;
use App\Models\InsurancePlan;
use App\Models\InsuranceProduct;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    use FiltersRequests, GuardsCompanyAccess;

    public function __construct(private NotificationService $notify) {}

    public function index(Request $request, InsuranceProduct $product)
    {
        $denied = $this->ensureCompanyAccess($request, $product->insurance_company_id);

        if ($denied) {
            return $denied;
        }

        $query = $product->plans()->getQuery();

        $this->applyFilters($query, $request, ['code', 'name_ar', 'name_en']);

        $plans = $query->paginate($this->perPage($request));

        return ApiResponse::success(
            PlanResource::collection($plans->items()),
            null,
            ApiResponse::meta($plans->currentPage(), $plans->perPage(), $plans->lastPage(), $plans->total())
        );
    }

    public function store(PlanStoreRequest $request, InsuranceProduct $product)
    {
        $denied = $this->ensureCompanyAccess($request, $product->insurance_company_id);

        if ($denied) {
            return $denied;
        }

        $data = $request->validated();

        $exists = $product->plans()->where('code', $data['code'])->exists();
        if ($exists) {
            return ApiResponse::validation(['code' => ['كود الخطة مستخدم مسبقاً داخل هذا المنتج']]);
        }

        $plan = $product->plans()->create($data);

        $this->notify->audit('plan.created', $plan, null, $plan->toArray(), $product->insurance_company_id);

        return ApiResponse::created(new PlanResource($plan), 'تم إنشاء الخطة بنجاح');
    }

    public function update(PlanStoreRequest $request, InsurancePlan $plan)
    {
        $plan->load('product');

        $denied = $this->ensureCompanyAccess($request, $plan->product?->insurance_company_id);

        if ($denied) {
            return $denied;
        }

        $before = $plan->toArray();
        $plan->update($request->validated());

        $this->notify->audit('plan.updated', $plan, $before, $plan->toArray(), $plan->product->insurance_company_id);

        return ApiResponse::success(new PlanResource($plan), 'تم تحديث الخطة');
    }

    public function destroy(Request $request, InsurancePlan $plan)
    {
        $plan->load('product');

        $companyId = $plan->product?->insurance_company_id;

        $denied = $this->ensureCompanyAccess($request, $companyId);

        if ($denied) {
            return $denied;
        }

        $this->notify->audit('plan.deleted', $plan, $plan->toArray(), null, $companyId);

        $plan->delete();

        return ApiResponse::success(null, 'تم حذف الخطة');
    }
}