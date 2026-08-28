<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'user_id',
        'insurance_company_id',
        'vehicle_id',
        'policy_id',
        'insurance_request_id',
        'subtotal',
        'fees',
        'tax',
        'discount',
        'amount',
        'currency',
        'status',
        'description',
        'due_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'float',
            'fees' => 'float',
            'tax' => 'float',
            'discount' => 'float',
            'amount' => 'float',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(InsuranceCompany::class, 'insurance_company_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function policy()
    {
        return $this->belongsTo(Policy::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}