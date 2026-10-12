<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RechargeCardBatch extends Model
{
    protected $fillable = [
        'batch_number',
        'amount',
        'quantity',
        'created_by',
        'codes_file_path',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:3',
            'quantity' => 'integer',
        ];
    }

    public function cards()
    {
        return $this->hasMany(RechargeCard::class, 'batch_id');
    }

    public function creator()
    {
        return $this->belongsTo(AdminUser::class, 'created_by');
    }
}
