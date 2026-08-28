<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Customer\QuoteStoreRequest;
use App\Http\Resources\Api\V1\QuoteResource;
use App\Models\InsurancePlan;
use App\Models\InsuranceQuote;
use App\Models\Vehicle;
use App\Services\PricingService;
use App\Services\SerialGenerator;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class QuoteController extends Controller
{
    public function __construct(private PricingService $pricing) {}

    public function store(QuoteStoreRequest $request)
    {
        /** @var Vehicle $vehicle */
        $vehicle = Vehicle::query()
            ->where('id', $request->vehicle_id)
            ->where('owner_id', $request->user('customer')->id)
            ->first();

        if (! $vehicle) {
            return ApiResponse::validation(['vehicle_id' => ['المركبة غير موجودة أو لا تملكها']]);
        }

        /** @var InsurancePlan $plan */
        $plan = InsurancePlan::query()
            ->with('product.company')
            ->where('id', $request->insurance_plan_id)
            ->where('is_active', true)
            ->first();

        if (! $plan || $plan->product->status !== 'active' || $plan->product->company->status !== 'active') {
            return ApiResponse::validation(['insurance_plan_id' => ['خطة التأمين غير متاحة']]);
        }

        $quote = $this->pricing->calculate($plan, $vehicle, $request->options ?? []);

        $quote = InsuranceQuote::create([
            'uuid' => SerialGenerator::uuid(),
            'user_id' => $request->user('customer')->id,
            'vehicle_id' => $vehicle->id,
            'insurance_company_id' => $plan->product->insurance_company_id,
            'insurance_product_id' => $plan->insurance_product_id,
            'insurance_plan_id' => $plan->id,
            'base_amount' => $quote['base_amount'],
            'adjustments_amount' => $quote['adjustments_amount'],
            'fees_amount' => $quote['fees_amount'],
            'tax_amount' => $quote['tax_amount'],
            'total_amount' => $quote['total_amount'],
            'currency' => $quote['currency'],
            'pricing_snapshot' => $quote,
            'expires_at' => now()->addDays(7),
            'status' => 'active',
        ]);

        $quote->load(['company', 'product', 'plan', 'vehicle']);

        return ApiResponse::created(new QuoteResource($quote), 'تم إنشاء عرض السعر');
    }

    public function show(Request $request, string $uuid)
    {
        $quote = InsuranceQuote::query()
            ->with(['company', 'product', 'plan', 'vehicle'])
            ->where('uuid', $uuid)
            ->where('user_id', $request->user('customer')->id)
            ->first();

        if (! $quote) {
            return ApiResponse::notFound('عرض السعر غير موجود');
        }

        if ($quote->status === 'active' && $quote->expires_at->isPast()) {
            $quote->update(['status' => 'expired']);
        }

        return ApiResponse::success(new QuoteResource($quote));
    }
}