<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\RevokePolicyRequest;
use App\Http\Resources\Api\V1\AdminPolicyResource;
use App\Models\Policy;
use App\Services\NotificationService;
use App\Services\PolicyDocumentService;
use App\Services\WalletService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class PolicyController extends Controller
{
    use FiltersRequests;

    public function __construct(private NotificationService $notify) {}

    public function index(Request $request)
    {
        $admin = $request->user('admin');
        $companyIds = $admin->isSystemAdmin() ? null : $admin->accessibleCompanyIds();

        $query = Policy::query()
            ->with(['company', 'product', 'plan', 'vehicle', 'owner']);

        if ($companyIds !== null) {
            $query->whereIn('insurance_company_id', $companyIds);
        }

        $this->applyFilters($query, $request, ['policy_number', 'serial_number']);

        $policies = $query->orderByDesc('created_at')->paginate($this->perPage($request));

        return ApiResponse::success(
            AdminPolicyResource::collection($policies->items()),
            null,
            ApiResponse::meta($policies->currentPage(), $policies->perPage(), $policies->lastPage(), $policies->total())
        );
    }

    public function show(Request $request, Policy $policy)
    {
        $admin = $request->user('admin');
        if (! $admin->isSystemAdmin() && ! $admin->canAccessCompany($policy->insurance_company_id)) {
            return ApiResponse::forbidden('لا تملك وصولاً لهذه الشركة');
        }

        $policy->load(['company', 'product', 'plan', 'vehicle', 'owner', 'invoice']);

        return ApiResponse::success(new AdminPolicyResource($policy));
    }

    /**
     * Serves the policy PDF to the admin. `?inline=1` previews it in the
     * browser; `?regenerate=1` rebuilds it first.
     */
    public function document(Request $request, Policy $policy)
    {
        $admin = $request->user('admin');
        if (! $admin->isSystemAdmin() && ! $admin->canAccessCompany($policy->insurance_company_id)) {
            return ApiResponse::forbidden('لا تملك وصولاً لهذه الشركة');
        }

        return app(PolicyDocumentService::class)->response(
            $policy,
            inline: $request->boolean('inline'),
            force: $request->boolean('regenerate'),
        );
    }

    public function revoke(RevokePolicyRequest $request, Policy $policy)
    {
        if (in_array($policy->status, ['revoked', 'cancelled'], true)) {
            return ApiResponse::error('الوثيقة ملغاة أو مبطلة مسبقاً', 'INVALID_STATE', null, 422);
        }

        $before = ['status' => $policy->status];
        $policy->update([
            'status' => 'revoked',
            'revoked_at' => now(),
            'revoked_by' => $request->user('admin')->id,
            'revoke_reason' => $request->reason,
        ]);

        if ($policy->vehicle_id && $policy->vehicle?->active_policy_id === $policy->id) {
            $policy->vehicle->update(['active_policy_id' => null]);
        }

        $this->refundWalletInvoice($policy);

        $this->notify->policyRevoked($policy->owner, $policy);
        $this->notify->audit('policy.revoked', $policy, $before, $policy->toArray(), $policy->insurance_company_id);

        return ApiResponse::success(new AdminPolicyResource($policy->load(['company', 'product', 'plan', 'vehicle', 'owner'])), 'تم إبطال الوثيقة');
    }

    public function cancel(RevokePolicyRequest $request, Policy $policy)
    {
        if (in_array($policy->status, ['revoked', 'cancelled'], true)) {
            return ApiResponse::error('الوثيقة ملغاة أو مبطلة مسبقاً', 'INVALID_STATE', null, 422);
        }

        $before = ['status' => $policy->status];
        $policy->update([
            'status' => 'cancelled',
            'revoked_at' => now(),
            'revoked_by' => $request->user('admin')->id,
            'revoke_reason' => $request->reason,
        ]);

        if ($policy->vehicle_id && $policy->vehicle?->active_policy_id === $policy->id) {
            $policy->vehicle->update(['active_policy_id' => null]);
        }

        $this->refundWalletInvoice($policy);

        $this->notify->policyRevoked($policy->owner, $policy);
        $this->notify->audit('policy.cancelled', $policy, $before, $policy->toArray(), $policy->insurance_company_id);

        return ApiResponse::success(new AdminPolicyResource($policy->load(['company', 'product', 'plan', 'vehicle', 'owner'])), 'تم إلغاء الوثيقة');
    }

    /**
     * Return a wallet-paid invoice to the customer once, when the policy is
     * revoked or cancelled. Invoices settled outside the wallet are ignored.
     */
    private function refundWalletInvoice(Policy $policy): void
    {
        $invoice = $policy->invoice()->first();

        if ($invoice) {
            app(WalletService::class)->refundPaidInvoice($invoice, 'policy_'.$policy->status);
        }
    }
}
