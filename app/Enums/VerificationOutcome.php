<?php

namespace App\Enums;

enum VerificationOutcome: string
{
    case Active = 'active';
    case ExpiringSoon = 'expiring_soon';
    case Expired = 'expired';
    case Invalid = 'invalid';
    case NotFound = 'not_found';

    public function isValid(): bool
    {
        return $this === self::Active;
    }
}