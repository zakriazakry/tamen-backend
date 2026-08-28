<?php

namespace App\Enums;

enum PolicyStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Revoked = 'revoked';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'معلقة',
            self::Active => 'سارية',
            self::Revoked => 'مبطلة',
            self::Cancelled => 'ملغاة',
        };
    }
}