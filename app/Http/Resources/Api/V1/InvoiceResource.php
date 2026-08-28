<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'user_id' => $this->user_id,
            'insurance_company_id' => $this->insurance_company_id,
            'vehicle_id' => $this->vehicle_id,
            'policy_id' => $this->policy_id,
            'insurance_request_id' => $this->insurance_request_id,
            'subtotal' => (float) $this->subtotal,
            'fees' => (float) $this->fees,
            'tax' => (float) $this->tax,
            'discount' => (float) $this->discount,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'description' => $this->description,
            'due_at' => $this->due_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'company' => $this->whenLoaded('company', fn () => [
                'id' => $this->company->id,
                'name_ar' => $this->company->name_ar,
            ]),
            'vehicle' => $this->whenLoaded('vehicle', fn () => [
                'id' => $this->vehicle->id,
                'make' => $this->vehicle->make,
                'model' => $this->vehicle->model,
                'plate_number' => $this->vehicle->plate_number,
            ]),
        ];
    }
}