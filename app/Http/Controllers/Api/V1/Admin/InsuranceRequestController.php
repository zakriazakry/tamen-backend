<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\RejectRequestRequest;
use App\Http\Resources\Api\V1\AdminInsuranceRequestResource;
use App\Models\InsuranceRequest;
use App\Services\PolicyIssuanceService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class InsuranceRequestController extends Controller
{
    use FiltersRequests;

    public function __construct(private PolicyIssuanceService $issuance) {}

    public function index(Request $request)
    {
        $admin = $request->user('admin');
        $companyIds = $admin->isSystemAdmin() ? null : $admin->accessibleCompanyIds();

        $query = InsuranceRequest::query()
            ->with(['company', 'product', 'plan', 'vehicle', 'documents', 'user', 'policy']);

        if ($companyIds !== null) {
            $query->whereIn('insurance_company_id', $companyIds);
        }

        $this->applyFilters($query, $request, ['request_number', 'status']);

        $requests = $query->orderByDesc('created_at')->paginate($this->perPage($request));

        return ApiResponse::success(
            AdminInsuranceRequestResource::collection($requests->items()),
            null,
            ApiResponse::meta($requests->currentPage(), $requests->perPage(), $requests->lastPage(), $requests->total())
        );
    }

    public function show(Request $request, InsuranceRequest $insuranceRequest)
    {
        $admin = $request->user('admin');
        if (! $admin->isSystemAdmin() && ! $admin->canAccessCompany($insuranceRequest->insurance_company_id)) {
            return ApiResponse::forbidden('لا تملك وصولاً لهذه الشركة');
        }

        $insuranceRequest->load(['company', 'product', 'plan', 'vehicle', 'documents', 'user', 'quote', 'policy']);

        return ApiResponse::success(new AdminInsuranceRequestResource($insuranceRequest));
    }

    public function approve(Request $request, InsuranceRequest $insuranceRequest)
    {
        if (! in_array($insuranceRequest->status, ['pending_review', 'pending_payment'], true)) {
            return ApiResponse::error('الطلب غير جاهز للموافقة', 'INVALID_STATE', null, 422);
        }

        $insuranceRequest->update([
            'status' => 'pending_payment',
            'reviewed_by' => $request->user('admin')->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        app(\App\Services\NotificationService::class)->audit('request.approved', $insuranceRequest, null, $insuranceRequest->toArray(), $insuranceRequest->insurance_company_id);
        $insuranceRequest->load(['company', 'product', 'plan', 'vehicle', 'documents', 'user', 'policy']);

        return ApiResponse::success(new AdminInsuranceRequestResource($insuranceRequest), 'تمت الموافقة على الطلب');
    }

    public function reject(RejectRequestRequest $request, InsuranceRequest $insuranceRequest)
    {
        if (in_array($insuranceRequest->status, ['issued', 'cancelled'], true)) {
            return ApiResponse::error('لا يمكن رفض هذا الطلب', 'INVALID_STATE', null, 422);
        }

        $insuranceRequest->update([
            'status' => 'rejected',
            'rejection_reason' => $request->reason,
            'reviewed_by' => $request->user('admin')->id,
            'reviewed_at' => now(),
        ]);

        app(\App\Services\NotificationService::class)->audit('request.rejected', $insuranceRequest, null, $insuranceRequest->toArray(), $insuranceRequest->insurance_company_id);
        $insuranceRequest->load(['company', 'product', 'plan', 'vehicle', 'documents', 'user', 'policy']);

        return ApiResponse::success(new AdminInsuranceRequestResource($insuranceRequest), 'تم رفض الطلب');
    }

    public function issue(Request $request, InsuranceRequest $insuranceRequest)
    {
        if (! in_array($insuranceRequest->status, ['approved', 'paid', 'pending_payment'], true)) {
            return ApiResponse::error('الطلب غير جاهز للإصدار', 'INVALID_STATE', null, 422);
        }

        $policy = $this->issuance->issueFromRequest(
            $insuranceRequest,
            $request->user('admin'),
            paid: $request->boolean('mark_paid', true),
        );

        app(\App\Services\NotificationService::class)->audit('request.issued', $insuranceRequest, null, $insuranceRequest->toArray(), $insuranceRequest->insurance_company_id);

        return ApiResponse::success([
            'request' => new AdminInsuranceRequestResource($insuranceRequest->load(['company', 'product', 'plan', 'vehicle', 'documents', 'user', 'policy'])),
            'policy' => new \App\Http\Resources\Api\V1\AdminPolicyResource($policy->load(['company', 'product', 'plan', 'vehicle', 'owner'])),
        ], 'تم إصدار الوثيقة بنجاح');
    }
}