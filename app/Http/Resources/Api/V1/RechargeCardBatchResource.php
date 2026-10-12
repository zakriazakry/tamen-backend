<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RechargeCardBatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usedCount = isset($this->cards_used_count) ? (int) $this->cards_used_count : null;

        return [
            'id' => $this->id,
            'batch_number' => $this->batch_number,
            'amount' => (string) $this->amount,
            'quantity' => (int) $this->quantity,
            'total_value' => number_format((float) $this->amount * (int) $this->quantity, 3, '.', ''),
            'used_count' => $usedCount,
            'remaining_count' => $usedCount !== null ? (int) $this->quantity - $usedCount : null,
            'created_by' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
