<?php

namespace App\Services;

use App\Models\InsurancePlan;
use App\Models\InsuranceProduct;
use App\Models\Vehicle;
use Illuminate\Support\Collection;

/**
 * Computes a unified quote price from the plan base price and the plan's
 * pricing rules, evaluated against the vehicle (and future customer options).
 */
class PricingService
{
    public function calculate(InsurancePlan $plan, Vehicle $vehicle, array $options = []): array
    {
        $base = (float) $plan->base_price;
        $adjustments = 0.0;
        $details = [];

        foreach ($plan->activePricingRules()->get() as $rule) {
            $applies = $this->evaluateCondition($rule->condition_key, $rule->operator, $rule->condition_value, $vehicle);

            if (! $applies) {
                continue;
            }

            $amount = match ($rule->rule_type) {
                'fixed_adjustment' => (float) $rule->adjustment_value,
                'percentage' => $base * ((float) $rule->adjustment_value / 100),
                'multiplier' => $base * ((float) $rule->adjustment_value - 1),
                default => 0.0,
            };

            $adjustments += $amount;
            $details[] = [
                'rule' => $rule->name,
                'type' => $rule->rule_type,
                'amount' => round($amount, 3),
            ];
        }

        $fees = 0.0;
        $taxRate = (float) ($plan->metadata['tax_rate'] ?? 0);
        $tax = ($base + $adjustments + $fees) * ($taxRate / 100);
        $total = $base + $adjustments + $fees + $tax;

        return [
            'base_amount' => round($base, 3),
            'adjustments_amount' => round($adjustments, 3),
            'fees_amount' => round($fees, 3),
            'tax_amount' => round($tax, 3),
            'total_amount' => round($total, 3),
            'currency' => $plan->currency,
            'tax_rate' => $taxRate,
            'rule_details' => $details,
        ];
    }

    private function evaluateCondition(string $key, string $operator, mixed $value, Vehicle $vehicle): bool
    {
        $actual = match ($key) {
            'vehicle_type' => $vehicle->vehicle_type,
            'vehicle_year' => $vehicle->year,
            'vehicle_make' => strtolower($vehicle->make),
            default => null,
        };

        $expected = $value;

        return match ($operator) {
            'in' => $actual !== null && is_array($expected) && in_array($actual, $expected, true),
            'not_in' => $actual !== null && is_array($expected) && ! in_array($actual, $expected, true),
            'eq', '=' => $actual !== null && (string) $actual === (string) $expected,
            'neq', '!=' => $actual !== null && (string) $actual !== (string) $expected,
            'gt', '>' => $actual !== null && (float) $actual > (float) $expected,
            'gte', '>=' => $actual !== null && (float) $actual >= (float) $expected,
            'lt', '<' => $actual !== null && (float) $actual < (float) $expected,
            'lte', '<=' => $actual !== null && (float) $actual <= (float) $expected,
            default => false,
        };
    }

    public static function eligiblePlansForVehicle(Collection $plans, Vehicle $vehicle): Collection
    {
        return $plans->filter(function (InsurancePlan $plan) use ($vehicle) {
            if ($plan->min_vehicle_year && $vehicle->year < $plan->min_vehicle_year) {
                return false;
            }
            if ($plan->max_vehicle_year && $vehicle->year > $plan->max_vehicle_year) {
                return false;
            }

            return true;
        })->values();
    }
}