<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;

class AdminClaimResource extends ClaimResource
{
    public function toArray(Request $request): array
    {
        $data = parent::toArray($request);

        $data['vehicle'] = $this->whenLoaded('policy', fn () => $this->policy->vehicle ? [
            'id' => $this->policy->vehicle->id,
            'make' => $this->policy->vehicle->make,
            'model' => $this->policy->vehicle->model,
            'year' => $this->policy->vehicle->year,
            'plate_number' => $this->policy->vehicle->plate_number,
        ] : null);

        $data['days_open'] = $this->incident_at
            ? (int) $this->incident_at->diffInDays(now())
            : null;

        return $data;
    }
}
