<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\SerialGenerator;
use App\Services\WalletService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function __construct(private WalletService $wallet) {}

    /**
     * Pay an invoice — the wallet is the only accepted method.
     */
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

        $user = $request->user('customer');

        $payment = DB::transaction(function () use ($invoice, $user) {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            // Re-checked under lock so a concurrent double-tap cannot charge twice.
            if ($locked->status === 'paid') {
                return null;
            }

            // Atomic wallet debit keyed by the invoice — idempotent by reference.
            $transaction = $this->wallet->debit(
                $user->id,
                (string) $locked->amount,
                'invoice-payment:'.$locked->id,
                'دفع الفاتورة '.$locked->invoice_number,
                ['invoice_id' => $locked->id],
            );

            $locked->update(['status' => 'paid', 'paid_at' => now()]);

            return Payment::query()->firstOrCreate(
                ['invoice_id' => $locked->id, 'provider' => 'wallet'],
                [
                    'uuid' => SerialGenerator::uuid(),
                    'user_id' => $locked->user_id,
                    'provider_transaction_id' => $transaction->reference,
                    'amount' => $locked->amount,
                    'currency' => $locked->currency,
                    'status' => 'paid',
                    'paid_at' => now(),
                ],
            );
        });

        if ($payment === null) {
            return ApiResponse::error('الفاتورة مدفوعة مسبقاً', 'ALREADY_PAID', null, 422);
        }

        $invoice->refresh()->load(['company', 'vehicle']);

        return ApiResponse::success([
            'payment' => $payment->only(['id', 'uuid', 'amount', 'currency', 'status', 'paid_at']),
            'invoice' => new InvoiceResource($invoice),
        ], 'تمت عملية الدفع من المحفظة بنجاح');
    }

    public function show(Request $request, Payment $payment)
    {
        if ($payment->user_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('الدفعة غير موجودة');
        }

        return ApiResponse::success($payment->only(['id', 'uuid', 'invoice_id', 'provider', 'amount', 'currency', 'status', 'paid_at']));
    }
}
