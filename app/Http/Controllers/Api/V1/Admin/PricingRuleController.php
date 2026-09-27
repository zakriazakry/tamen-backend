<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\PricingRuleStoreRequest;
use App\Http\Resources\Api\V1\PricingRuleResource;
use App\Models\InsurancePlan;
use App\Models\PlanPricingRule;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class PricingRuleController extends Controller
{
    use GuardsCompanyAccess;

    public function __construct(private NotificationService $notify) {}

    public function index(Request $request, InsurancePlan $plan)
    {
        $denied = $this->ensureCompanyAccess($request, $plan->product->insurance_company_id);

        if ($denied) {
            return $denied;
        }

        return ApiResponse::success(PricingRuleResource::collection($plan->pricingRules()->orderBy('priority')->get()));
    }

    public function store(PricingRuleStoreRequest $request, InsurancePlan $plan)
    {
        $denied = $this->ensureCompanyAccess($request, $plan->product->insurance_company_id);

        if ($denied) {
            return $denied;
        }

        $rule = $plan->pricingRules()->create($request->validated());

        $this->notify->audit('pricing_rule.created', $rule, null, $rule->toArray(), $plan->product->insurance_company_id);

        return ApiResponse::created(new PricingRuleResource($rule), 'تم إنشاء القاعدة بنجاح');
    }

    public function update(PricingRuleStoreRequest $request, PlanPricingRule $rule)
    {
        $rule->load('plan.product');

        $denied = $this->ensureCompanyAccess($request, $rule->plan?->product?->insurance_company_id);

        if ($denied) {
            return $denied;
        }

        $before = $rule->toArray();
        $rule->update($request->validated());

        $this->notify->audit('pricing_rule.updated', $rule, $before, $rule->toArray(), $rule->plan->product->insurance_company_id);

        return ApiResponse::success(new PricingRuleResource($rule), 'تم تحديث القاعدة');
    }

    public function destroy(Request $request, PlanPricingRule $rule)
    {
        $rule->load('plan.product');

        $companyId = $rule->plan?->product?->insurance_company_id;

        $denied = $this->ensureCompanyAccess($request, $companyId);

        if ($denied) {
            return $denied;
        }

        $this->notify->audit('pricing_rule.deleted', $rule, $rule->toArray(), null, $companyId);

        $rule->delete();

        return ApiResponse::success(null, 'تم حذف القاعدة');
    }
}