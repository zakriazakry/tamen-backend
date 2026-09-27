<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Http\Resources\Api\V1\PaymentResource;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentWebhookLog;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    use FiltersRequests;

    public function invoices(Request $request)
    {
        $admin = $request->user('admin');
        $companyIds = $admin->isSystemAdmin() ? null : $admin->accessibleCompanyIds();

        $query = Invoice::query()->with(['company', 'vehicle', 'user']);

        if ($companyIds !== null) {
            $query->whereIn('insurance_company_id', $companyIds);
        }

        $this->applyFilters($query, $request, ['invoice_number', 'description', 'status']);

        $invoices = $query->orderByDesc('created_at')->paginate($this->perPage($request));

        return ApiResponse::success(
            InvoiceResource::collection($invoices->items()),
            null,
            ApiResponse::meta($invoices->currentPage(), $invoices->perPage(), $invoices->lastPage(), $invoices->total())
        );
    }

    public function payments(Request $request)
    {
        $admin = $request->user('admin');
        $companyIds = $admin->isSystemAdmin() ? null : $admin->accessibleCompanyIds();

        $query = Payment::query()->with('invoice.company');

        if ($companyIds !== null) {
            $query->whereHas('invoice', fn ($q) => $q->whereIn('insurance_company_id', $companyIds));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $payments = $query->orderByDesc('created_at')->paginate($this->perPage($request));

        return ApiResponse::success(
            PaymentResource::collection($payments->items()),
            null,
            ApiResponse::meta($payments->currentPage(), $payments->perPage(), $payments->lastPage(), $payments->total())
        );
    }

    public function webhooks(Request $request)
    {
        $query = PaymentWebhookLog::query();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $logs = $query->orderByDesc('created_at')->paginate($this->perPage($request));

        return ApiResponse::success(
            $logs->items(),
            null,
            ApiResponse::meta($logs->currentPage(), $logs->perPage(), $logs->lastPage(), $logs->total())
        );
    }
}