<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsuranceRequestDocument extends Model
{
    protected $fillable = [
        'insurance_request_id',
        'requirement_id',
        'key',
        'file_path',
        'original_name',
        'mime_type',
        'size',
        'status',
        'rejection_reason',
    ];

    public function insuranceRequest()
    {
        return $this->belongsTo(InsuranceRequest::class);
    }

    public function requirement()
    {
        return $this->belongsTo(ProductDocumentRequirement::class, 'requirement_id');
    }

    public function getUrlAttribute(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        return asset('storage/'.$this->file_path);
    }
}