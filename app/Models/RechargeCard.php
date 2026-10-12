<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RechargeCard extends Model
{
    public const STATUS_UNUSED = 'unused';

    public const STATUS_USED = 'used';

    public const STATUS_DISABLED = 'disabled';

    protected $fillable = [
        'batch_id',
        'code_hash',
        'amount',
        'status',
        'used_by',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:3',
            'used_at' => 'datetime',
        ];
    }

    /**
     * Deterministic keyed hash of a card code. HMAC with the app key means the
     * stored value cannot be reversed or pre-computed from a public rainbow
     * table, while still allowing an exact-match lookup at redemption time.
     */
    public static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    public function batch()
    {
        return $this->belongsTo(RechargeCardBatch::class, 'batch_id');
    }

    public function usedBy()
    {
        return $this->belongsTo(User::class, 'used_by');
    }
}
