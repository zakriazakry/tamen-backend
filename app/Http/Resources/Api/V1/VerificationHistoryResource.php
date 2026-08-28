<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VerificationHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'officer_id' => $this->officer_id,
            'serial_number' => $this->serial_number,
            'vehicle_plate' => $this->vehicle_plate,
            'policy_status' => $this->policy_status,
            'verification_method' => $this->verification_method,
            'verified_at' => $this->verified_at?->toIso8601String(),
        ];
    }
}