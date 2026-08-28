<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfficerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'service_number' => $this->service_number,
            'name' => $this->name,
            'station' => $this->station,
            'phone' => $this->phone,
            'is_active' => (bool) $this->is_active,
        ];
    }
}