<?php

namespace App\Services;

use App\Exceptions\WalletException;
use App\Models\InsuranceRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Collects the full insurance fee from the customer's wallet when an insurance
 * request is submitted.
 *
 * Guarantees (mirrors WalletService):
 *  - the fee is the quote total when a quote exists, otherwise the plan price;
 *  - the charge and the paid invoice are written inside ONE DB transaction;
 *  - an already-paid request is never charged again (idempotent);
 *  - an insufficient balance aborts the whole submission (rollback).
 */
class InsuranceRequestPaymentService
{
    public function __construct(private WalletService $wallet) {}

    /** The exact amount owed for a request, as a precise decimal string. */
    public function amountFor(InsuranceRequest $request): string
    {
        $request->loadMissing(['quote', 'plan']);

        $amount = $request->quote?->total_amount ?? $request->plan?->base_price;

        if ($amount === null) {
            throw new WalletException('تعذّر تحديد رسوم التأمين لهذا الطلب.', 'INSURANCE_FEE_MISSING');
        }

        return Money::normalize((string) $amount);
    }

    /**
     * Debits the full fee and returns the paid invoice for the request.
     * Safe to call twice — a request that already has a paid invoice is
     * returned untouched.
     */
    public function payFromWallet(InsuranceRequest $request, User $user): Invoice
    {
        return DB::transaction(function () use ($request) {
            /** @var InsuranceRequest $locked */
            $locked = InsuranceRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            $existing = Invoice::query()
                ->where('insurance_request_id', $locked->id)
                ->where('status', 'paid')
                ->orderByDesc('id')
                ->first();

            if ($existing) {
                return $existing;
            }

            $amount = $this->amountFor($locked);

            $invoice = Invoice::query()->create([
                'invoice_number' => SerialGenerator::invoiceNumber(),
                'user_id' => $locked->user_id,
                'insurance_company_id' => $locked->insurance_company_id,
                'vehicle_id' => $locked->vehicle_id,
                'insurance_request_id' => $locked->id,
                'subtotal' => $amount,
                'fees' => 0,
                'tax' => 0,
                'discount' => 0,
                'amount' => $amount,
                'currency' => $locked->plan?->currency ?? config('wallet.currency', 'LYD'),
                'status' => 'pending',
                'description' => 'رسوم طلب التأمين '.$locked->request_number,
            ]);

            if (Money::isPositive($amount)) {
                // Keyed by the invoice so it is idempotent and refundable.
                $this->wallet->debit(
                    $locked->user_id,
                    $amount,
                    'invoice-payment:'.$invoice->id,
                    'دفع رسوم طلب التأمين '.$locked->request_number,
                    ['insurance_request_id' => $locked->id, 'invoice_id' => $invoice->id],
                );
            }

            $invoice->update(['status' => 'paid', 'paid_at' => now()]);

            Payment::query()->firstOrCreate(
                ['invoice_id' => $invoice->id, 'provider' => 'wallet'],
                [
                    'uuid' => SerialGenerator::uuid(),
                    'user_id' => $locked->user_id,
                    'provider_transaction_id' => 'insurance-request:'.$locked->id,
                    'amount' => $amount,
                    'currency' => $invoice->currency,
                    'status' => 'paid',
                    'paid_at' => now(),
                ],
            );

            return $invoice;
        });
    }
}
