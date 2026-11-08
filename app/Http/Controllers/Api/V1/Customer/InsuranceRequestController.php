<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Customer\DocumentUploadRequest;
use App\Http\Requests\Api\V1\Customer\InsuranceRequestStoreRequest;
use App\Http\Resources\Api\V1\InsuranceRequestResource;
use App\Models\InsurancePlan;
use App\Models\InsuranceProduct;
use App\Models\InsuranceQuote;
use App\Models\InsuranceRequest;
use App\Models\Invoice;
use App\Models\ProductDocumentRequirement;
use App\Models\Vehicle;
use App\Services\InsuranceRequestPaymentService;
use App\Services\SerialGenerator;
use App\Services\WalletService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InsuranceRequestController extends Controller
{
    public function index(Request $request)
    {
        $requests = InsuranceRequest::query()
            ->with(['company', 'product', 'plan', 'vehicle', 'documents', 'policy'])
            ->where('user_id', $request->user('customer')->id)
            ->orderByDesc('created_at')
            ->paginate((int) $request->get('per_page', 20));

        return ApiResponse::success(
            InsuranceRequestResource::collection($requests->items()),
            null,
            ApiResponse::meta(
                $requests->currentPage(),
                $requests->perPage(),
                $requests->lastPage(),
                $requests->total()
            )
        );
    }

    public function store(InsuranceRequestStoreRequest $request)
    {
        $vehicle = Vehicle::query()
            ->where('id', $request->vehicle_id)
            ->where('owner_id', $request->user('customer')->id)
            ->first();

        if (! $vehicle) {
            return ApiResponse::validation(['vehicle_id' => ['المركبة غير موجودة أو لا تملكها']]);
        }

        // One active insurance request per vehicle at a time.
        $activeRequestExists = InsuranceRequest::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereIn('status', ['draft', 'pending_documents', 'pending_review', 'approved', 'pending_payment', 'paid'])
            ->exists();

        if ($activeRequestExists) {
            return ApiResponse::validation(
                ['vehicle_id' => ['هذه المركبة لديها طلب تأمين قيد المعالجة بالفعل']],
                'المركبة لديها طلب تأمين قيد المعالجة'
            );
        }

        $plan = InsurancePlan::query()
            ->with('product.company')
            ->where('id', $request->insurance_plan_id)
            ->where('is_active', true)
            ->first();

        if (! $plan || $plan->product->status !== 'active' || $plan->product->company->status !== 'active') {
            return ApiResponse::validation(['insurance_plan_id' => ['خطة التأمين غير متاحة']]);
        }

        $quote = null;
        if ($request->quote_id) {
            $quote = InsuranceQuote::query()
                ->where('id', $request->quote_id)
                ->where('user_id', $request->user('customer')->id)
                ->where('status', 'active')
                ->where('vehicle_id', $vehicle->id)
                ->where('insurance_plan_id', $plan->id)
                ->where('insurance_product_id', $plan->insurance_product_id)
                ->where('insurance_company_id', $plan->product->insurance_company_id)
                ->where('expires_at', '>', now())
                ->first();

            if (! $quote) {
                return ApiResponse::validation(['quote_id' => ['عرض السعر غير صالح أو منتهي أو لا يطابق المركبة والخطة المختارة']]);
            }
        }

        $insuranceRequest = InsuranceRequest::create([
            'request_number' => SerialGenerator::requestNumber(),
            'user_id' => $request->user('customer')->id,
            'vehicle_id' => $vehicle->id,
            'insurance_company_id' => $plan->product->insurance_company_id,
            'insurance_product_id' => $plan->insurance_product_id,
            'insurance_plan_id' => $plan->id,
            'quote_id' => $quote?->id,
            'status' => 'pending_documents',
            'metadata' => $quote ? ['total_amount' => $quote->total_amount, 'currency' => $quote->currency] : null,
        ]);

        if ($quote) {
            $quote->update(['status' => 'converted']);
        }

        $insuranceRequest->load(['company', 'product', 'plan', 'vehicle', 'documents']);

        return ApiResponse::created(new InsuranceRequestResource($insuranceRequest), 'تم إنشاء طلب التأمين');
    }

    public function show(Request $request, InsuranceRequest $insuranceRequest)
    {
        if ($insuranceRequest->user_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('الطلب غير موجود');
        }

        $insuranceRequest->load(['company', 'product', 'plan', 'vehicle', 'documents', 'quote', 'policy']);

        return ApiResponse::success(new InsuranceRequestResource($insuranceRequest));
    }

    public function uploadDocument(DocumentUploadRequest $request, InsuranceRequest $insuranceRequest)
    {
        if ($insuranceRequest->user_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('الطلب غير موجود');
        }

        if (! in_array($insuranceRequest->status, ['draft', 'pending_documents', 'pending_review'], true)) {
            return ApiResponse::error('لا يمكن رفع مستندات على هذا الطلب', 'INVALID_STATE', null, 422);
        }

        $requirement = ProductDocumentRequirement::query()
            ->where('id', $request->requirement_id)
            ->where('insurance_product_id', $insuranceRequest->insurance_product_id)
            ->first();

        if (! $requirement) {
            return ApiResponse::validation(['requirement_id' => ['متطلب غير صالح لهذا المنتج']]);
        }

        if (! $requirement->is_active) {
            return ApiResponse::validation(['requirement_id' => ['متطلب المستند غير متاح']]);
        }

        // Enforce each product's declared limits before writing any file.
        $rules = ['required', 'file', 'max:'.min(10240, max(1, (int) $requirement->max_size_mb) * 1024)];
        if (! empty($requirement->file_types)) {
            $rules[] = 'mimetypes:'.implode(',', $requirement->file_types);
        }
        $request->validate(['file' => $rules]);

        $file = $request->file('file');

        $path = $file->store("requests/{$insuranceRequest->id}", 'public');

        $document = $insuranceRequest->documents()->create([
            'requirement_id' => $requirement->id,
            'key' => $requirement->key,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'status' => 'pending',
        ]);

        return ApiResponse::created($document->only(['id', 'key', 'original_name', 'status']), 'تم رفع المستند');
    }

    public function submit(Request $request, InsuranceRequest $insuranceRequest)
    {
        if ($insuranceRequest->user_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('الطلب غير موجود');
        }

        if ($insuranceRequest->status !== 'pending_documents') {
            return ApiResponse::error('الطلب غير جاهز للتقديم', 'INVALID_STATE', null, 422);
        }

        $requiredKeys = ProductDocumentRequirement::query()
            ->where('insurance_product_id', $insuranceRequest->insurance_product_id)
            ->where('is_required', true)
            ->where('is_active', true)
            ->pluck('key');

        $uploadedKeys = $insuranceRequest->documents()->pluck('key');

        $missing = $requiredKeys->diff($uploadedKeys);
        if ($missing->isNotEmpty()) {
            return ApiResponse::validation(
                ['documents' => ['المستندات المطلوبة ناقصة: '.$missing->implode(', ')]],
                'المستندات المطلوبة غير مكتملة'
            );
        }

        $user = $request->user('customer');

        // The full insurance fee must be settled from the wallet before the
        // request leaves pending_documents. Anything less aborts the submission.
        DB::transaction(function () use ($insuranceRequest, $user) {
            app(InsuranceRequestPaymentService::class)->payFromWallet($insuranceRequest, $user);

            $product = InsuranceProduct::find($insuranceRequest->insurance_product_id);
            $autoIssue = $product?->company->auto_issue_enabled && ! $product->requires_manual_review;

            $insuranceRequest->update([
                'status' => $autoIssue ? 'approved' : 'pending_review',
                'submitted_at' => now(),
            ]);
        });

        $insuranceRequest->load(['company', 'product', 'plan', 'vehicle', 'documents']);

        return ApiResponse::success(new InsuranceRequestResource($insuranceRequest), 'تم تقديم الطلب ودفع الرسوم من المحفظة');
    }

    public function cancel(Request $request, InsuranceRequest $insuranceRequest)
    {
        if ($insuranceRequest->user_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('الطلب غير موجود');
        }

        if (in_array($insuranceRequest->status, ['issued', 'cancelled'], true)) {
            return ApiResponse::error('لا يمكن إلغاء هذا الطلب', 'INVALID_STATE', null, 422);
        }

        DB::transaction(function () use ($insuranceRequest) {
            $insuranceRequest->update(['status' => 'cancelled']);

            // Refund a wallet-paid invoice exactly once (idempotent by reference).
            $invoice = Invoice::query()
                ->where('insurance_request_id', $insuranceRequest->id)
                ->where('status', 'paid')
                ->first();

            if ($invoice) {
                app(WalletService::class)->refundPaidInvoice($invoice, 'request_cancelled');
            }
        });

        return ApiResponse::success(new InsuranceRequestResource($insuranceRequest), 'تم إلغاء الطلب');
    }
}
