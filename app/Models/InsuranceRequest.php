<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsuranceRequest extends Model
{
    protected $fillable = [
        'request_number',
        'user_id',
        'vehicle_id',
        'insurance_company_id',
        'insurance_product_id',
        'insurance_plan_id',
        'quote_id',
        'status',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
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

    public function quote()
    {
        return $this->belongsTo(InsuranceQuote::class, 'quote_id');
    }

    public function documents()
    {
        return $this->hasMany(InsuranceRequestDocument::class);
    }

    /** The policy issued from this request, once it has been issued. */
    public function policy()
    {
        return $this->hasOne(Policy::class, 'insurance_request_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }

    public function scopePendingReview($query)
    {
        return $query->where('status', 'pending_review');
    }
}