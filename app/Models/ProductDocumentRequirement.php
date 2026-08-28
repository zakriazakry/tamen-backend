<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductDocumentRequirement extends Model
{
    protected $fillable = [
        'insurance_product_id',
        'key',
        'label_ar',
        'label_en',
        'file_types',
        'max_size_mb',
        'is_required',
        'validation_rules',
        'display_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'file_types' => 'array',
            'max_size_mb' => 'integer',
            'is_required' => 'boolean',
            'validation_rules' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function product()
    {
        return $this->belongsTo(InsuranceProduct::class, 'insurance_product_id');
    }
}