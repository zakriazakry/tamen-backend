<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'make' => $this->make,
            'model' => $this->model,
            'year' => (int) $this->year,
            'color' => $this->color,
            'plate_number' => $this->plate_number,
            'vin' => $this->vin,
            'registration_number' => $this->registration_number,
            'vehicle_type' => $this->vehicle_type,
            'image' => $this->image_path,
            'active_policy_id' => $this->active_policy_id,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}