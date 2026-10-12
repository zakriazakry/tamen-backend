<?php

namespace App\Services;

use App\Models\AdminUser;
use App\Models\InsurancePlan;
use App\Models\InsuranceProduct;
use App\Models\InsuranceRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Policy;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Issues a policy as one full DB transaction:
 * validate → payment → lock quote → generate policy + serial → QR payload
 * → mark vehicle active policy → invoice/payment linkage → events.
 */
class PolicyIssuanceService
{
    public function __construct(
        private PricingService $pricing,
    ) {}

    public function issueFromRequest(InsuranceRequest $request, AdminUser $admin, bool $paid = true): Policy
    {
        if ($request->status === 'issued' && $request->policy) {
            return $request->policy;
        }

        $policy = DB::transaction(function () use ($request, $admin, $paid) {
            $request->refresh();
            if (! in_array($request->status, ['approved', 'paid', 'pending_payment'], true)) {
                throw new RuntimeException('الطلب غير جاهز للإصدار');
            }

            $plan = $request->plan()->lockForUpdate()->first();
            $product = $request->product;
            $company = $request->company;
            $vehicle = $request->vehicle()->lockForUpdate()->first();
            $owner = $request->user;

            // When the customer already paid from the wallet at submission, the
            // invoice exists — reuse it instead of charging/invoicing again.
            $invoice = Invoice::query()
                ->where('insurance_request_id', $request->id)
                ->orderByDesc('id')
                ->first();

            $price = (float) $plan->base_price;
            if ($request->quote) {
                $price = (float) $request->quote->total_amount;
            }
            if ($invoice) {
                $price = (float) $invoice->amount;
            }

            $startsAt = now();
            $expiresAt = $startsAt->copy()->addMonths((int) $plan->duration_months)->subSecond();

            $policy = Policy::create([
                'policy_number' => SerialGenerator::policyNumber($company->policy_prefix ?: 'POL'),
                'serial_number' => SerialGenerator::policySerial($company->serial_prefix ?: 'LIC'),
                'insurance_company_id' => $company->id,
                'insurance_product_id' => $product->id,
                'insurance_plan_id' => $plan->id,
                'insurance_request_id' => $request->id,
                'owner_id' => $owner->id,
                'vehicle_id' => $vehicle->id,
                'status' => 'active',
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt,
                'issued_at' => now(),
                'price' => $price,
                'currency' => $plan->currency,
                'policy_data_snapshot' => [
                    'company' => ['id' => $company->id, 'name_ar' => $company->name_ar, 'name_en' => $company->name_en],
                    'product' => ['id' => $product->id, 'name_ar' => $product->name_ar, 'code' => $product->code],
                    'plan' => ['id' => $plan->id, 'name_ar' => $plan->name_ar, 'duration_months' => $plan->duration_months],
                    'price' => $price,
                    'currency' => $plan->currency,
                    'terms' => 'وثيقة تأمين المركبات — الشروط العامة',
                ],
            ]);

            if ($invoice) {
                // Already paid from the wallet at submission — just link it.
                $invoice->update(['policy_id' => $policy->id]);
            } else {
                $invoice = Invoice::create([
                    'invoice_number' => SerialGenerator::invoiceNumber(),
                    'user_id' => $owner->id,
                    'insurance_company_id' => $company->id,
                    'vehicle_id' => $vehicle->id,
                    'policy_id' => $policy->id,
                    'insurance_request_id' => $request->id,
                    'subtotal' => $price,
                    'fees' => 0,
                    'tax' => 0,
                    'discount' => 0,
                    'amount' => $price,
                    'currency' => $plan->currency,
                    'status' => $paid ? 'paid' : 'pending',
                    'description' => "تأمين مركبة {$vehicle->make} {$vehicle->model} لمدة {$plan->duration_months} شهر",
                    'paid_at' => $paid ? now() : null,
                ]);

                if ($paid) {
                    Payment::create([
                        'uuid' => SerialGenerator::uuid(),
                        'invoice_id' => $invoice->id,
                        'user_id' => $owner->id,
                        'provider' => 'mock',
                        'provider_transaction_id' => 'MOCK-'.now()->timestamp,
                        'amount' => $price,
                        'currency' => $plan->currency,
                        'status' => 'paid',
                        'paid_at' => now(),
                    ]);
                }
            }

            $policy->update(['invoice_id' => $invoice->id]);

            $vehicle->update(['active_policy_id' => $policy->id]);

            $request->update([
                'status' => 'issued',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            app(NotificationService::class)->policyIssued($owner, $policy);

            return $policy;
        });

        // The PDF is produced outside the transaction: a rendering problem must
        // never roll back an issued policy.
        $this->generateDocument($policy);

        return $policy;
    }

    /**
     * Simple direct issuance used by the legacy app flow (vehicle + plan only).
     */
    public function issueDirect(User $owner, Vehicle $vehicle, InsurancePlan $plan, InsuranceProduct $product): Policy
    {
        $policy = DB::transaction(function () use ($owner, $vehicle, $plan, $product) {
            $quote = $this->pricing->calculate($plan, $vehicle);

            $startsAt = now();
            $expiresAt = $startsAt->copy()->addMonths((int) $plan->duration_months)->subSecond();

            $policy = Policy::create([
                'policy_number' => SerialGenerator::policyNumber($product->company->policy_prefix ?: 'POL'),
                'serial_number' => SerialGenerator::policySerial($product->company->serial_prefix ?: 'LIC'),
                'insurance_company_id' => $product->insurance_company_id,
                'insurance_product_id' => $product->id,
                'insurance_plan_id' => $plan->id,
                'owner_id' => $owner->id,
                'vehicle_id' => $vehicle->id,
                'status' => 'active',
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt,
                'issued_at' => now(),
                'price' => $quote['total_amount'],
                'currency' => $plan->currency,
                'policy_data_snapshot' => [
                    'company' => ['id' => $product->company->id, 'name_ar' => $product->company->name_ar],
                    'product' => ['id' => $product->id, 'name_ar' => $product->name_ar, 'code' => $product->code],
                    'plan' => ['id' => $plan->id, 'name_ar' => $plan->name_ar, 'duration_months' => $plan->duration_months],
                    'price' => $quote['total_amount'],
                    'currency' => $plan->currency,
                ],
            ]);

            $invoice = Invoice::create([
                'invoice_number' => SerialGenerator::invoiceNumber(),
                'user_id' => $owner->id,
                'insurance_company_id' => $product->insurance_company_id,
                'vehicle_id' => $vehicle->id,
                'policy_id' => $policy->id,
                'subtotal' => $quote['total_amount'],
                'fees' => 0,
                'tax' => 0,
                'discount' => 0,
                'amount' => $quote['total_amount'],
                'currency' => $plan->currency,
                'status' => 'pending',
                'description' => "تأمين مركبة {$vehicle->make} {$vehicle->model} لمدة {$plan->duration_months} شهر",
            ]);

            // The wallet is the only payment method — no policy is issued unpaid.
            if (Money::isPositive((string) $quote['total_amount'])) {
                app(WalletService::class)->debit(
                    $owner->id,
                    (string) $quote['total_amount'],
                    'invoice-payment:'.$invoice->id,
                    'دفع رسوم الوثيقة '.$policy->policy_number,
                    ['policy_id' => $policy->id, 'invoice_id' => $invoice->id],
                );
            }

            $invoice->update(['status' => 'paid', 'paid_at' => now()]);

            $policy->update(['invoice_id' => $invoice->id]);

            Payment::create([
                'uuid' => SerialGenerator::uuid(),
                'invoice_id' => $invoice->id,
                'user_id' => $owner->id,
                'provider' => 'wallet',
                'provider_transaction_id' => 'policy-direct:'.$policy->id,
                'amount' => $quote['total_amount'],
                'currency' => $plan->currency,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            $vehicle->update(['active_policy_id' => $policy->id]);

            app(NotificationService::class)->policyIssued($owner, $policy);

            return $policy;
        });

        $this->generateDocument($policy);

        return $policy;
    }

    /**
     * Best-effort PDF rendering. The policy is already valid at this point, so
     * a document failure is reported instead of surfacing to the caller.
     */
    private function generateDocument(Policy $policy): void
    {
        try {
            app(PolicyDocumentService::class)->generate($policy);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
