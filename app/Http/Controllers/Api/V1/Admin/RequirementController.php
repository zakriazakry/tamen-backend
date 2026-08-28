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
    public function __construct(private NotificationService $notify) {}

    public function index(Request $request, InsuranceProduct $product)
    {
        return ApiResponse::success(RequirementResource::collection($product->requirements()->orderBy('display_order')->get()));
    }

    public function store(RequirementStoreRequest $request, InsuranceProduct $product)
    {
        $requirement = $product->requirements()->create($request->validated());

        $this->notify->audit('requirement.created', $requirement, null, $requirement->toArray(), $product->insurance_company_id);

        return ApiResponse::created(new RequirementResource($requirement), 'تم إنشاء المتطلب بنجاح');
    }

    public function update(RequirementStoreRequest $request, ProductDocumentRequirement $requirement)
    {
        $before = $requirement->toArray();
        $requirement->update($request->validated());

        $this->notify->audit('requirement.updated', $requirement, $before, $requirement->toArray(), $requirement->product->insurance_company_id);

        return ApiResponse::success(new RequirementResource($requirement), 'تم تحديث المتطلب');
    }

    public function destroy(ProductDocumentRequirement $requirement)
    {
        $companyId = $requirement->product->insurance_company_id;
        $this->notify->audit('requirement.deleted', $requirement, $requirement->toArray(), null, $companyId);

        $requirement->delete();

        return ApiResponse::success(null, 'تم حذف المتطلب');
    }
}