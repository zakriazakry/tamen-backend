<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Customer\PolicyStoreRequest;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Http\Resources\Api\V1\PlanResource;
use App\Http\Resources\Api\V1\PolicyResource;
use App\Models\InsurancePlan;
use App\Models\Policy;
use App\Models\Vehicle;
use App\Services\PolicyDocumentService;
use App\Services\PolicyIssuanceService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class PolicyController extends Controller
{
    public function __construct(private PolicyIssuanceService $issuance) {}

    public function index(Request $request)
    {
        $policies = Policy::query()
            ->with(['company', 'product', 'plan', 'vehicle'])
            ->ownedBy($request->user('customer')->id)
            ->orderByDesc('issued_at')
            ->get();

        return ApiResponse::success(PolicyResource::collection($policies));
    }

    public function show(Request $request, Policy $policy)
    {
        if ($policy->owner_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('الوثيقة غير موجودة');
        }

        $policy->load(['company', 'product', 'plan', 'vehicle']);

        return ApiResponse::success(new PolicyResource($policy));
    }

    public function forVehicle(Request $request, Vehicle $vehicle)
    {
        if ($vehicle->owner_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('المركبة غير موجودة');
        }

        $policy = Policy::query()
            ->with(['company', 'product', 'plan', 'vehicle'])
            ->where('id', $vehicle->active_policy_id)
            ->first();

        if (! $policy || $policy->computedStatus() === 'expired') {
            return ApiResponse::error('لا توجد وثيقة سارية لهذه المركبة', 'NO_ACTIVE_POLICY', null, 404);
        }

        return ApiResponse::success(new PolicyResource($policy));
    }

    /**
     * Serves the policy PDF. `?inline=1` previews it in the browser instead of
     * downloading; `?regenerate=1` rebuilds the file first.
     */
    public function document(Request $request, Policy $policy)
    {
        if ($policy->owner_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('الوثيقة غير موجودة');
        }

        return app(PolicyDocumentService::class)->response(
            $policy,
            inline: $request->boolean('inline'),
            force: $request->boolean('regenerate'),
        );
    }

    /**
     * Legacy direct issuance flow used by the current Flutter app:
     * vehicle_id + plan_id => policy + paid invoice (simulated).
     */
    public function store(PolicyStoreRequest $request)
    {
        $vehicle = Vehicle::query()
            ->where('id', $request->vehicle_id)
            ->where('owner_id', $request->user('customer')->id)
            ->first();

        if (! $vehicle) {
            return ApiResponse::validation(['vehicle_id' => ['المركبة غير موجودة أو لا تملكها']]);
        }

        $plan = InsurancePlan::query()
            ->with('product.company')
            ->where('id', $request->plan_id)
            ->where('is_active', true)
            ->first();

        if (! $plan) {
            return ApiResponse::validation(['plan_id' => ['خطة التأمين غير موجودة']]);
        }

        if ($vehicle->active_policy_id) {
            $active = Policy::find($vehicle->active_policy_id);
            if ($active && $active->computedStatus() === 'active') {
                return ApiResponse::error('المركبة لديها وثيقة سارية بالفعل', 'ALREADY_INSURED', null, 422);
            }
        }

        $policy = $this->issuance->issueDirect(
            $request->user('customer'),
            $vehicle,
            $plan,
            $plan->product
        );

        $policy->load(['company', 'product', 'plan', 'vehicle']);

        return ApiResponse::created([
            'policy' => new PolicyResource($policy),
            'invoice' => new InvoiceResource($policy->invoice),
        ], 'تم إصدار وثيقة التأمين بنجاح');
    }

    /** Legacy plans list for backward compatibility with the current app. */
    public function plans()
    {
        $plans = InsurancePlan::query()
            ->with('product.company')
            ->where('is_active', true)
            ->whereHas('product', fn ($q) => $q->where('status', 'active'))
            ->whereHas('product.company', fn ($q) => $q->where('status', 'active'))
            ->orderBy('display_order')
            ->get();

        return ApiResponse::success(PlanResource::collection($plans));
    }
}