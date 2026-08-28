<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Claim extends Model
{
    protected $fillable = [
        'claim_number',
        'policy_id',
        'user_id',
        'insurance_company_id',
        'status',
        'incident_at',
        'incident_location',
        'description',
        'requested_amount',
        'approved_amount',
        'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'incident_at' => 'datetime',
            'requested_amount' => 'float',
            'approved_amount' => 'float',
        ];
    }

    public function policy()
    {
        return $this->belongsTo(Policy::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(InsuranceCompany::class, 'insurance_company_id');
    }

    public function documents()
    {
        return $this->hasMany(ClaimDocument::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }
}