<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\RequirementStoreRequest;
use App\Http\Resources\Api\V1\RequirementResource;
use App\Models\InsuranceProduct;
use App\Models\ProductDocumentRequirement;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class RequirementController extends Controller
{
    use GuardsCompanyAccess;

    public function __construct(private NotificationService $notify) {}

    public function index(Request $request, InsuranceProduct $product)
    {
        $denied = $this->ensureCompanyAccess($request, $product->insurance_company_id);

        if ($denied) {
            return $denied;
        }

        return ApiResponse::success(RequirementResource::collection($product->requirements()->orderBy('display_order')->get()));
    }

    public function store(RequirementStoreRequest $request, InsuranceProduct $product)
    {
        $denied = $this->ensureCompanyAccess($request, $product->insurance_company_id);

        if ($denied) {
            return $denied;
        }

        $requirement = $product->requirements()->create($request->validated());

        $this->notify->audit('requirement.created', $requirement, null, $requirement->toArray(), $product->insurance_company_id);

        return ApiResponse::created(new RequirementResource($requirement), 'تم إنشاء المتطلب بنجاح');
    }

    public function update(RequirementStoreRequest $request, ProductDocumentRequirement $requirement)
    {
        $requirement->load('product');

        $denied = $this->ensureCompanyAccess($request, $requirement->product?->insurance_company_id);

        if ($denied) {
            return $denied;
        }

        $before = $requirement->toArray();
        $requirement->update($request->validated());

        $this->notify->audit('requirement.updated', $requirement, $before, $requirement->toArray(), $requirement->product->insurance_company_id);

        return ApiResponse::success(new RequirementResource($requirement), 'تم تحديث المتطلب');
    }

    public function destroy(Request $request, ProductDocumentRequirement $requirement)
    {
        $requirement->load('product');

        $companyId = $requirement->product?->insurance_company_id;

        $denied = $this->ensureCompanyAccess($request, $companyId);

        if ($denied) {
            return $denied;
        }

        $this->notify->audit('requirement.deleted', $requirement, $requirement->toArray(), null, $companyId);

        $requirement->delete();

        return ApiResponse::success(null, 'تم حذف المتطلب');
    }
}