<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Domain error for wallet / recharge-card operations. Rendered as a JSON
 * envelope ({success:false, code, message}) with an appropriate HTTP status by
 * the handler registered in bootstrap/app.php.
 */
class WalletException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'WALLET_ERROR',
        public readonly int $status = 422,
    ) {
        parent::__construct($message);
    }

    public static function insufficientBalance(): self
    {
        return new self('الرصيد غير كافٍ لإتمام العملية.', 'INSUFFICIENT_BALANCE');
    }

    public static function invalidAmount(): self
    {
        return new self('قيمة المبلغ غير صحيحة.', 'INVALID_AMOUNT');
    }

    public static function invalidCard(): self
    {
        return new self('رمز التعبئة غير صحيح أو غير موجود.', 'INVALID_RECHARGE_CARD');
    }

    public static function cardAlreadyUsed(): self
    {
        return new self('تم استخدام هذا الكرت مسبقًا.', 'RECHARGE_CARD_USED');
    }

    public static function cardDisabled(): self
    {
        return new self('هذا الكرت معطّل.', 'RECHARGE_CARD_DISABLED');
    }

    public static function invalidQuantity(int $max): self
    {
        return new self("عدد الكروت يجب أن يكون بين 1 و {$max}.", 'INVALID_QUANTITY');
    }

    public static function userNotFound(): self
    {
        return new self('المستخدم غير موجود.', 'WALLET_USER_NOT_FOUND', 404);
    }
}
