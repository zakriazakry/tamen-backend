<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isCustomer = str_contains($request->path(), 'customer');

        $data = [
            'id' => $this->id,
            'code' => $this->code,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'logo_url' => $this->logo_url,
        ];

        if (! $isCustomer) {
            $data += [
                'legal_name' => $this->legal_name,
                'phone' => $this->phone,
                'email' => $this->email,
                'website' => $this->website,
                'address' => $this->address,
                'status' => $this->status,
                'policy_prefix' => $this->policy_prefix,
                'serial_prefix' => $this->serial_prefix,
                'auto_issue_enabled' => (bool) $this->auto_issue_enabled,
                'settings' => $this->settings,
                'created_at' => $this->created_at?->toIso8601String(),
                'branches_count' => $this->whenCounted('branches'),
                'products_count' => $this->whenCounted('products'),
                'policies_count' => $this->whenCounted('policies'),
            ];
        }

        return $data;
    }
}