<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminInsuranceRequestResource extends InsuranceRequestResource
{
    public function toArray(Request $request): array
    {
        $data = parent::toArray($request);
        $data['customer'] = $this->whenLoaded('user', fn () => [
            'id' => $this->user->id,
            'name' => $this->user->name,
            'phone' => $this->user->phone,
            'email' => $this->user->email,
        ]);

        return $data;
    }
}