<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityHistory extends Model
{
    protected $table = 'activity_history';

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'body',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}