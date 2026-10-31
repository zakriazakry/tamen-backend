<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Customer\ClaimStoreRequest;
use App\Http\Resources\Api\V1\ClaimDocumentResource;
use App\Http\Resources\Api\V1\ClaimResource;
use App\Models\Claim;
use App\Models\Policy;
use App\Services\NotificationService;
use App\Services\SerialGenerator;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ClaimController extends Controller
{
    public function __construct(private NotificationService $notify) {}

    public function index(Request $request)
    {
        $claims = Claim::query()
            ->with(['company', 'policy.vehicle'])
            ->where('user_id', $request->user('customer')->id)
            ->orderByDesc('created_at')
            ->paginate((int) $request->get('per_page', 20));

        return ApiResponse::success(
            ClaimResource::collection($claims->items()),
            null,
            ApiResponse::meta($claims->currentPage(), $claims->perPage(), $claims->lastPage(), $claims->total())
        );
    }

    public function store(ClaimStoreRequest $request)
    {
        $customer = $request->user('customer');

        $policy = Policy::query()
            ->where('id', $request->policy_id)
            ->where('owner_id', $customer->id)
            ->first();

        if (! $policy) {
            return ApiResponse::validation(['policy_id' => ['الوثيقة غير موجودة أو لا تملكها']]);
        }

        if (in_array($policy->computedStatus(), ['expired', 'revoked', 'cancelled'], true)) {
            return ApiResponse::validation(['policy_id' => ['لا يمكن تقديم مطالبة على وثيقة منتهية أو ملغاة']]);
        }

        $claim = Claim::create([
            'claim_number' => SerialGenerator::claimNumber(),
            'policy_id' => $policy->id,
            'user_id' => $customer->id,
            'insurance_company_id' => $policy->insurance_company_id,
            'status' => 'submitted',
            'incident_at' => $request->incident_at,
            'incident_location' => $request->incident_location,
            'description' => $request->description,
            'requested_amount' => $request->requested_amount,
        ]);

        foreach ($request->file('documents', []) as $index => $document) {
            $file = is_array($document) ? ($document['file'] ?? null) : $document;
            $type = is_array($document) ? ($document['type'] ?? 'other') : 'other';

            if (! $file) {
                continue;
            }

            $claim->documents()->create([
                'type' => $type,
                'file_path' => $file->store("claims/{$claim->id}", 'public'),
                'metadata' => [
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ],
            ]);
        }

        $this->notify->activity($customer, 'claim_submitted', 'تقديم مطالبة', "تم تقديم المطالبة {$claim->claim_number}.");
        $this->notify->audit('claim.submitted', $claim, null, ['status' => $claim->status], $claim->insurance_company_id);

        $claim->load(['company', 'policy.vehicle', 'documents']);

        return ApiResponse::created(new ClaimResource($claim), 'تم تقديم المطالبة بنجاح');
    }

    public function show(Request $request, Claim $claim)
    {
        if ($claim->user_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('المطالبة غير موجودة');
        }

        $claim->load(['company', 'policy.vehicle', 'documents', 'reviewer']);

        return ApiResponse::success(new ClaimResource($claim));
    }

    public function uploadDocument(Request $request, Claim $claim)
    {
        if ($claim->user_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('المطالبة غير موجودة');
        }

        if (! in_array($claim->status, ['submitted', 'under_review'], true)) {
            return ApiResponse::error('لا يمكن إضافة مستندات لهذه المطالبة', 'INVALID_STATE', null, 422);
        }

        $request->validate([
            'type' => ['required', 'string', 'max:50'],
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $file = $request->file('file');

        $document = $claim->documents()->create([
            'type' => $request->type,
            'file_path' => $file->store("claims/{$claim->id}", 'public'),
            'metadata' => [
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ],
        ]);

        return ApiResponse::created(
            new ClaimDocumentResource($document),
            'تم رفع المستند'
        );
    }

    public function cancel(Request $request, Claim $claim)
    {
        if ($claim->user_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('المطالبة غير موجودة');
        }

        if (! in_array($claim->status, ['submitted', 'under_review'], true)) {
            return ApiResponse::error('لا يمكن إلغاء هذه المطالبة', 'INVALID_STATE', null, 422);
        }

        $before = ['status' => $claim->status];
        $claim->update(['status' => 'closed']);

        $this->notify->audit('claim.cancelled', $claim, $before, ['status' => 'closed'], $claim->insurance_company_id);

        return ApiResponse::success(new ClaimResource($claim->load(['company', 'policy.vehicle', 'documents'])), 'تم إلغاء المطالبة');
    }
}
