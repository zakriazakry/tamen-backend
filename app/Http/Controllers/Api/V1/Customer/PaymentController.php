<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Http\Resources\Api\V1\PaymentResource;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\SerialGenerator;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function pay(Request $request, Invoice $invoice)
    {
        if ($invoice->user_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('الفاتورة غير موجودة');
        }

        if ($invoice->status === 'paid') {
            return ApiResponse::error('الفاتورة مدفوعة مسبقاً', 'ALREADY_PAID', null, 422);
        }

        if ($invoice->status === 'cancelled' || $invoice->status === 'refunded') {
            return ApiResponse::error('لا يمكن الدفع على هذه الفاتورة', 'INVALID_STATE', null, 422);
        }

        // Payment is simulated (mock provider) until a real gateway is integrated.
        $payment = Payment::create([
            'uuid' => SerialGenerator::uuid(),
            'invoice_id' => $invoice->id,
            'user_id' => $invoice->user_id,
            'provider' => 'mock',
            'provider_transaction_id' => 'MOCK-'.now()->timestamp,
            'amount' => $invoice->amount,
            'currency' => $invoice->currency,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $invoice->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $invoice->load(['company', 'vehicle']);

        return ApiResponse::success([
            'payment' => $payment->only(['id', 'uuid', 'amount', 'currency', 'status', 'paid_at']),
            'invoice' => new InvoiceResource($invoice),
        ], 'تمت عملية الدفع بنجاح');
    }

    public function show(Request $request, Payment $payment)
    {
        if ($payment->user_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('الدفعة غير موجودة');
        }

        return ApiResponse::success($payment->only(['id', 'uuid', 'invoice_id', 'provider', 'amount', 'currency', 'status', 'paid_at']));
    }
}