<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerificationHistory extends Model
{
    public $timestamps = false;

    protected $table = 'verification_history';

    protected $fillable = [
        'officer_id',
        'policy_id',
        'serial_number',
        'vehicle_plate',
        'policy_status',
        'verification_method',
        'verified_at',
        'device_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function officer()
    {
        return $this->belongsTo(Officer::class);
    }

    public function policy()
    {
        return $this->belongsTo(Policy::class);
    }
}