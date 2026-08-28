<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminPolicyResource extends PolicyResource
{
    public function toArray(Request $request): array
    {
        $data = parent::toArray($request);
        $data['revoked_at'] = $this->revoked_at?->toIso8601String();
        $data['revoked_by'] = $this->revoked_by;
        $data['revoke_reason'] = $this->revoke_reason;
        $data['policy_data_snapshot'] = $this->policy_data_snapshot;
        $data['owner'] = $this->whenLoaded('owner', fn () => [
            'id' => $this->owner->id,
            'name' => $this->owner->name,
            'phone' => $this->owner->phone,
        ]);
        $data['vehicle'] = $this->whenLoaded('vehicle', fn () => [
            'id' => $this->vehicle->id,
            'make' => $this->vehicle->make,
            'model' => $this->vehicle->model,
            'year' => $this->vehicle->year,
            'plate_number' => $this->vehicle->plate_number,
        ]);

        return $data;
    }
}