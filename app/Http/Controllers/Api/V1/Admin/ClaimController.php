<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AdminClaimResource;
use App\Models\Claim;
use App\Services\NotificationService;
use App\Services\WalletService;
use App\Support\ApiResponse;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClaimController extends Controller
{
    use FiltersRequests;

    public function __construct(private NotificationService $notify) {}

    public function index(Request $request)
    {
        $admin = $request->user('admin');
        $companyIds = $admin->isSystemAdmin() ? null : $admin->accessibleCompanyIds();

        $query = Claim::query()
            ->with(['company', 'user', 'policy.vehicle', 'reviewer'])
            ->withCount('documents');

        if ($companyIds !== null) {
            $query->whereIn('insurance_company_id', $companyIds);
        }

        $this->applyFilters($query, $request, ['claim_number', 'description', 'incident_location']);

        if ($request->filled('priority')) {
            // "open" claims are the ones that still need a decision.
            if ($request->input('priority') === 'open') {
                $query->whereIn('status', ['submitted', 'under_review']);
            }
        }

        $claims = $query->orderByDesc('created_at')->paginate($this->perPage($request));

        return ApiResponse::success(
            AdminClaimResource::collection($claims->items()),
            null,
            ApiResponse::meta($claims->currentPage(), $claims->perPage(), $claims->lastPage(), $claims->total())
        );
    }

    public function show(Request $request, Claim $claim)
    {
        if (! $this->canAccess($request, $claim)) {
            return ApiResponse::forbidden('لا تملك وصولاً لهذه الشركة');
        }

        $claim->load(['company', 'user', 'policy.vehicle', 'reviewer', 'documents']);

        return ApiResponse::success(new AdminClaimResource($claim));
    }

    public function review(Request $request, Claim $claim)
    {
        if (! $this->canAccess($request, $claim)) {
            return ApiResponse::forbidden('لا تملك وصولاً لهذه الشركة');
        }

        if ($claim->status !== 'submitted') {
            return ApiResponse::error('لا يمكن بدء مراجعة هذه المطالبة', 'INVALID_STATE', null, 422);
        }

        $before = ['status' => $claim->status];
        $claim->update([
            'status' => 'under_review',
            'reviewed_by' => $request->user('admin')->id,
            'reviewed_at' => now(),
        ]);

        $this->notify->audit('claim.under_review', $claim, $before, ['status' => $claim->status], $claim->insurance_company_id);

        return ApiResponse::success($this->fresh($claim), 'تم بدء مراجعة المطالبة');
    }

    public function approve(Request $request, Claim $claim)
    {
        if (! $this->canAccess($request, $claim)) {
            return ApiResponse::forbidden('لا تملك وصولاً لهذه الشركة');
        }

        if (! in_array($claim->status, ['submitted', 'under_review'], true)) {
            return ApiResponse::error('لا يمكن اعتماد هذه المطالبة في حالتها الحالية', 'INVALID_STATE', null, 422);
        }

        $validated = $request->validate([
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $before = ['status' => $claim->status, 'approved_amount' => $claim->approved_amount];
        $claim->update([
            'status' => 'approved',
            'approved_amount' => $validated['approved_amount'] ?? $claim->requested_amount,
            'review_note' => $validated['review_note'] ?? $claim->review_note,
            'reviewed_by' => $request->user('admin')->id,
            'reviewed_at' => now(),
        ]);

        $this->notify->notify(
            $claim->user,
            'claim_approved',
            'تم اعتماد مطالبتك',
            "تم اعتماد المطالبة {$claim->claim_number} بمبلغ ".number_format((float) $claim->approved_amount, 2).' د.ل.',
            'claim',
            $claim->id,
        );
        $this->notify->activity($claim->user, 'claim_approved', 'اعتماد مطالبة', "تم اعتماد المطالبة {$claim->claim_number}.");
        $this->notify->audit('claim.approved', $claim, $before, $claim->toArray(), $claim->insurance_company_id);

        return ApiResponse::success($this->fresh($claim), 'تم اعتماد المطالبة');
    }

    public function reject(Request $request, Claim $claim)
    {
        if (! $this->canAccess($request, $claim)) {
            return ApiResponse::forbidden('لا تملك وصولاً لهذه الشركة');
        }

        if (! in_array($claim->status, ['submitted', 'under_review'], true)) {
            return ApiResponse::error('لا يمكن رفض هذه المطالبة في حالتها الحالية', 'INVALID_STATE', null, 422);
        }

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:1000'],
        ], [
            'review_note.required' => 'سبب الرفض مطلوب',
        ]);

        $before = ['status' => $claim->status];
        $claim->update([
            'status' => 'rejected',
            'review_note' => $validated['review_note'],
            'reviewed_by' => $request->user('admin')->id,
            'reviewed_at' => now(),
        ]);

        $this->notify->notify(
            $claim->user,
            'claim_rejected',
            'تم رفض مطالبتك',
            "تم رفض المطالبة {$claim->claim_number}. السبب: {$validated['review_note']}",
            'claim',
            $claim->id,
        );
        $this->notify->activity($claim->user, 'claim_rejected', 'رفض مطالبة', "تم رفض المطالبة {$claim->claim_number}.");
        $this->notify->audit('claim.rejected', $claim, $before, $claim->toArray(), $claim->insurance_company_id);

        return ApiResponse::success($this->fresh($claim), 'تم رفض المطالبة');
    }

    public function pay(Request $request, Claim $claim)
    {
        if (! $this->canAccess($request, $claim)) {
            return ApiResponse::forbidden('لا تملك وصولاً لهذه الشركة');
        }

        if ($claim->status !== 'approved') {
            return ApiResponse::error('لا يمكن تعويض مطالبة غير معتمدة', 'INVALID_STATE', null, 422);
        }

        $amount = Money::normalize((string) ($claim->approved_amount ?? 0));

        if (! Money::isPositive($amount)) {
            return ApiResponse::error('المبلغ المعتمد يجب أن يكون أكبر من صفر', 'INVALID_STATE', null, 422);
        }

        $before = ['status' => $claim->status];

        // The status change and the wallet credit commit together. The unique
        // "claim-payout:{id}" reference makes the credit impossible to repeat.
        DB::transaction(function () use ($claim, $amount) {
            $claim->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            app(WalletService::class)->credit(
                $claim->user_id,
                $amount,
                'claim-payout:'.$claim->id,
                'تعويض المطالبة '.$claim->claim_number,
                ['claim_id' => $claim->id, 'policy_id' => $claim->policy_id],
            );
        });

        $formatted = number_format((float) $amount, 2).' د.ل';

        $this->notify->notify(
            $claim->user,
            'claim_paid',
            'تم إيداع تعويض المطالبة في محفظتك',
            "تم إيداع {$formatted} من تعويض المطالبة {$claim->claim_number} في محفظتك.",
            'claim',
            $claim->id,
        );
        $this->notify->activity($claim->user, 'claim_paid', 'صرف تعويض', "تم صرف تعويض المطالبة {$claim->claim_number}.");
        $this->notify->audit('claim.paid', $claim, $before, $claim->toArray(), $claim->insurance_company_id);

        return ApiResponse::success($this->fresh($claim), 'تم تسجيل صرف التعويض');
    }

    public function close(Request $request, Claim $claim)
    {
        if (! $this->canAccess($request, $claim)) {
            return ApiResponse::forbidden('لا تملك وصولاً لهذه الشركة');
        }

        if (! in_array($claim->status, ['paid', 'rejected'], true)) {
            return ApiResponse::error('لا يمكن إغلاق المطالبة في حالتها الحالية', 'INVALID_STATE', null, 422);
        }

        $before = ['status' => $claim->status];
        $claim->update(['status' => 'closed']);

        $this->notify->audit('claim.closed', $claim, $before, ['status' => $claim->status], $claim->insurance_company_id);

        return ApiResponse::success($this->fresh($claim), 'تم إغلاق المطالبة');
    }

    private function canAccess(Request $request, Claim $claim): bool
    {
        $admin = $request->user('admin');

        return $admin->isSystemAdmin() || $admin->canAccessCompany($claim->insurance_company_id);
    }

    private function fresh(Claim $claim): AdminClaimResource
    {
        return new AdminClaimResource(
            $claim->fresh(['company', 'user', 'policy.vehicle', 'reviewer', 'documents'])
        );
    }
}
