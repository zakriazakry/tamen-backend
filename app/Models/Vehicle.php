<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'owner_id',
        'make',
        'model',
        'year',
        'color',
        'plate_number',
        'vin',
        'registration_number',
        'vehicle_type',
        'image_path',
        'active_policy_id',
        'status',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function activePolicy()
    {
        return $this->belongsTo(Policy::class, 'active_policy_id');
    }

    public function policies()
    {
        return $this->hasMany(Policy::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return "{$this->make} {$this->model}";
    }
}