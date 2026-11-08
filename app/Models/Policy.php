<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Policy extends Model
{
    public const RENEWAL_WARNING_DAYS = 15;

    protected $fillable = [
        'policy_number',
        'serial_number',
        'insurance_company_id',
        'insurance_product_id',
        'insurance_plan_id',
        'insurance_request_id',
        'owner_id',
        'vehicle_id',
        'status',
        'starts_at',
        'expires_at',
        'issued_at',
        'revoked_at',
        'revoked_by',
        'revoke_reason',
        'price',
        'currency',
        'invoice_id',
        'policy_data_snapshot',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
            'price' => 'float',
            'policy_data_snapshot' => 'array',
        ];
    }

    public function company()
    {
        return $this->belongsTo(InsuranceCompany::class, 'insurance_company_id');
    }

    public function product()
    {
        return $this->belongsTo(InsuranceProduct::class, 'insurance_product_id');
    }

    public function plan()
    {
        return $this->belongsTo(InsurancePlan::class, 'insurance_plan_id');
    }

    public function insuranceRequest()
    {
        return $this->belongsTo(InsuranceRequest::class, 'insurance_request_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function revokedBy()
    {
        return $this->belongsTo(AdminUser::class, 'revoked_by');
    }

    public function getQrPayloadAttribute(): string
    {
        return 'insurance://verify/'.$this->serial_number;
    }

    public function getPdfUrlAttribute(): ?string
    {
        if (! $this->pdf_path) {
            return null;
        }

        return asset('storage/'.$this->pdf_path);
    }

    /**
     * Compute the current status dynamically (source of truth).
     * revoked/cancelled are always terminal; otherwise derive from expires_at.
     */
    public function computedStatus(?string $asOf = null): string
    {
        $now = $asOf ? Carbon::parse($asOf) : now();

        if (in_array($this->status, ['revoked', 'cancelled'], true)) {
            return $this->status;
        }

        if ($this->expires_at && $this->expires_at->lte($now)) {
            return 'expired';
        }

        if ($this->expires_at && $this->expires_at->lte($now->copy()->addDays(self::RENEWAL_WARNING_DAYS))) {
            return 'expiring_soon';
        }

        return 'active';
    }

    public function scopeOwnedBy($query, int $userId)
    {
        return $query->where('owner_id', $userId);
    }
}
