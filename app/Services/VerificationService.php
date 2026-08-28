<?php

namespace App\Services;

use App\Enums\VerificationOutcome;
use App\Models\Policy;
use App\Models\VerificationHistory;

/**
 * Computes policy status dynamically (source of truth) and builds the
 * public / officer verification DTO depending on access level.
 */
class VerificationService
{
    public function findPolicy(string $serial): ?Policy
    {
        $serial = strtoupper(trim($serial));

        return Policy::query()
            ->with(['company', 'vehicle', 'product', 'plan'])
            ->where('serial_number', $serial)
            ->first();
    }

    public function outcomeFor(Policy $policy): VerificationOutcome
    {
        $status = $policy->computedStatus();

        return match ($status) {
            'revoked', 'cancelled' => VerificationOutcome::Invalid,
            'expired' => VerificationOutcome::Expired,
            'expiring_soon' => VerificationOutcome::ExpiringSoon,
            default => VerificationOutcome::Active,
        };
    }

    /**
     * Full verification (used by officer endpoint). Records history.
     */
    public function verifyForOfficer(int $officerId, string $serial, string $method = 'serial'): array
    {
        $serial = strtoupper(trim($serial));
        $policy = $this->findPolicy($serial);
        $outcome = $policy ? $this->outcomeFor($policy) : VerificationOutcome::NotFound;

        $history = VerificationHistory::create([
            'officer_id' => $officerId,
            'policy_id' => $policy?->id,
            'serial_number' => $serial,
            'vehicle_plate' => $policy?->vehicle?->plate_number ?? 'غير معروف',
            'policy_status' => $outcome->value,
            'verification_method' => $method,
            'verified_at' => now(),
        ]);

        return $this->officerDto($serial, $outcome, $policy, $history->verified_at, $method);
    }

    /**
     * Public verification (no history recorded).
     */
    public function verifyPublic(string $serial): array
    {
        $serial = strtoupper(trim($serial));
        $policy = $this->findPolicy($serial);
        $outcome = $policy ? $this->outcomeFor($policy) : VerificationOutcome::NotFound;

        return $this->publicDto($serial, $outcome, $policy);
    }

    public function officerDto(string $serial, VerificationOutcome $outcome, ?Policy $policy, mixed $verifiedAt = null, string $method = 'serial'): array
    {
        return [
            'outcome' => $outcome->value,
            'is_valid' => $outcome->isValid(),
            'serial' => $serial,
            'verified_at' => ($verifiedAt ?? now())->toIso8601String(),
            'method' => $method,
            'company' => $policy?->company
                ? [
                    'id' => $policy->company->id,
                    'name_ar' => $policy->company->name_ar,
                    'logo_url' => $policy->company->logo_url,
                ]
                : null,
            'policy' => $policy
                ? [
                    'id' => $policy->id,
                    'policy_number' => $policy->policy_number,
                    'serial_number' => $policy->serial_number,
                    'status' => $policy->computedStatus(),
                    'coverage_type' => 'vehicle_insurance',
                    'starts_at' => $policy->starts_at?->toIso8601String(),
                    'expires_at' => $policy->expires_at?->toIso8601String(),
                    'issued_at' => $policy->issued_at?->toIso8601String(),
                    'price' => (float) $policy->price,
                    'currency' => $policy->currency,
                ]
                : null,
            'vehicle' => $policy?->vehicle
                ? [
                    'id' => $policy->vehicle->id,
                    'make' => $policy->vehicle->make,
                    'model' => $policy->vehicle->model,
                    'year' => $policy->vehicle->year,
                    'color' => $policy->vehicle->color,
                    'plate_number' => $policy->vehicle->plate_number,
                ]
                : null,
        ];
    }

    public function publicDto(string $serial, VerificationOutcome $outcome, ?Policy $policy): array
    {
        $officerDto = $this->officerDto($serial, $outcome, $policy);

        return [
            'outcome' => $officerDto['outcome'],
            'serial' => $officerDto['serial'],
            'is_valid' => $officerDto['is_valid'],
            'verified_at' => $officerDto['verified_at'],
            'policy' => $officerDto['policy'],
            'vehicle' => $officerDto['vehicle'],
        ];
    }
}