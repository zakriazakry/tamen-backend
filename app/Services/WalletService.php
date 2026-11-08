<?php

namespace App\Services;

use App\Exceptions\WalletException;
use App\Models\Invoice;
use App\Models\RechargeCard;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * The single gateway for every wallet balance change.
 *
 * Guarantees:
 *  - every movement runs inside a DB transaction with a row lock on the user;
 *  - balances can never go negative;
 *  - a `reference` is unique, so re-issuing the same operation is a no-op
 *    (idempotency) and concurrent duplicates cannot double-charge;
 *  - a full ledger row (before/after) is written for every movement;
 *  - amounts use exact decimal maths (App\Support\Money), never float.
 */
class WalletService
{
    public function getBalance(User|int $user): string
    {
        $id = $user instanceof User ? $user->id : $user;

        $balance = User::query()->whereKey($id)->value('wallet');

        if ($balance === null) {
            throw WalletException::userNotFound();
        }

        return Money::normalize((string) $balance);
    }

    /**
     * Add funds. Safe to call twice with the same reference.
     */
    public function credit(
        int $userId,
        string $amount,
        string $reference,
        ?string $description = null,
        array $metadata = [],
    ): WalletTransaction {
        return $this->apply($userId, WalletTransaction::TYPE_CREDIT, $amount, $reference, $description, $metadata);
    }

    /**
     * Remove funds. Safe to call twice with the same reference and rejects the
     * operation when the balance would go negative.
     */
    public function debit(
        int $userId,
        string $amount,
        string $reference,
        ?string $description = null,
        array $metadata = [],
    ): WalletTransaction {
        return $this->apply($userId, WalletTransaction::TYPE_DEBIT, $amount, $reference, $description, $metadata);
    }

    /**
     * Reverse a previously debited amount. Idempotent by reference, so a refund
     * is only ever applied once. The ledger is never mutated or deleted.
     */
    public function refund(
        int $userId,
        string $amount,
        string $reference,
        ?string $description = null,
        array $metadata = [],
    ): WalletTransaction {
        return $this->apply(
            $userId,
            WalletTransaction::TYPE_CREDIT,
            $amount,
            $reference,
            $description ?? 'استرداد مبلغ',
            $metadata,
        );
    }

    /**
     * Redeem a 10-digit recharge card: atomically marks it used and credits the
     * user. Resubmitting the same code never credits twice.
     */
    public function rechargeWithCard(User $user, string $code): WalletTransaction
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';

        if (! preg_match('/^\d{'.(int) config('wallet.card_code_length', 10).'}$/', $code)) {
            throw WalletException::invalidCard();
        }

        $hash = RechargeCard::hash($code);

        return DB::transaction(function () use ($user, $hash) {
            /** @var RechargeCard|null $card */
            $card = RechargeCard::query()->where('code_hash', $hash)->lockForUpdate()->first();

            if (! $card) {
                throw WalletException::invalidCard();
            }

            if ($card->status === RechargeCard::STATUS_DISABLED) {
                throw WalletException::cardDisabled();
            }

            if ($card->status === RechargeCard::STATUS_USED) {
                throw WalletException::cardAlreadyUsed();
            }

            $reference = 'recharge-card:'.$card->id;

            if (WalletTransaction::query()->where('reference', $reference)->exists()) {
                throw WalletException::cardAlreadyUsed();
            }

            $amount = Money::normalize((string) $card->amount);

            /** @var User $locked */
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $before = Money::normalize((string) $locked->wallet);
            $after = Money::add($before, $amount);

            $locked->wallet = $after;
            $locked->save();

            // Guard the card transition itself against a concurrent double-spend.
            $updated = RechargeCard::query()
                ->whereKey($card->id)
                ->where('status', RechargeCard::STATUS_UNUSED)
                ->update([
                    'status' => RechargeCard::STATUS_USED,
                    'used_by' => $locked->id,
                    'used_at' => now(),
                ]);

            if ($updated !== 1) {
                throw WalletException::cardAlreadyUsed();
            }

            return WalletTransaction::query()->create([
                'user_id' => $locked->id,
                'type' => WalletTransaction::TYPE_CREDIT,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'reference' => $reference,
                'description' => 'شحن المحفظة بكرت تعبئة',
                'metadata' => ['recharge_card_id' => $card->id, 'batch_id' => $card->batch_id],
            ]);
        });
    }

    /**
     * Refund a paid invoice back to the wallet — at most once.
     *
     * Only invoices actually settled from the wallet are refunded; an invoice
     * marked paid by an admin (no wallet debit) is left untouched so we never
     * create money that was never collected.
     */
    public function refundPaidInvoice(Invoice $invoice, string $reason = 'cancelled'): ?WalletTransaction
    {
        if ($invoice->status !== 'paid') {
            return null;
        }

        $wasPaidByWallet = WalletTransaction::query()
            ->where('reference', 'invoice-payment:'.$invoice->id)
            ->where('type', WalletTransaction::TYPE_DEBIT)
            ->exists();

        if (! $wasPaidByWallet) {
            return null;
        }

        // Nothing to credit for a zero-fee invoice — just close it out.
        if (! Money::isPositive((string) $invoice->amount)) {
            $invoice->update(['status' => 'refunded']);

            return null;
        }

        $transaction = $this->refund(
            $invoice->user_id,
            (string) $invoice->amount,
            'refund:invoice:'.$invoice->id,
            'استرداد الفاتورة '.$invoice->invoice_number,
            ['invoice_id' => $invoice->id, 'reason' => $reason],
        );

        $invoice->update(['status' => 'refunded']);

        return $transaction;
    }

    /** Lock both accounts in a stable order; commit both ledger entries together. */
    public function transfer(User $sender, int $recipientId, string $amount, string $key): WalletTransaction
    {
        $amount = Money::normalize($amount);
        if (! Money::isPositive($amount) || Money::compare($amount, '999999999.999') > 0) {
            throw WalletException::invalidAmount();
        }
        if ($sender->id === $recipientId) {
            throw new WalletException('لا يمكنك التحويل إلى محفظتك نفسها.', 'SELF_TRANSFER');
        }

        return DB::transaction(function () use ($sender, $recipientId, $amount, $key) {
            $users = User::query()->whereIn('id', [$sender->id, $recipientId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $from = $users->get($sender->id);
            $to = $users->get($recipientId);
            if (! $from || ! $to || $from->status !== 'active' || $to->status !== 'active') {
                throw new WalletException('الحساب غير متاح للتحويل.', 'TRANSFER_UNAVAILABLE');
            }
            $reference = 'transfer:'.$from->id.':'.$key;
            $existing = WalletTransaction::query()->where('reference', $reference.':out')->first();
            if ($existing) {
                if (Money::compare($existing->amount, $amount) !== 0 || ($existing->metadata['recipient_id'] ?? null) !== $recipientId) {
                    throw new WalletException('مرجع العملية مستخدم لتحويل مختلف.', 'TRANSFER_CONFLICT', 409);
                }

                return $existing;
            }
            // Check capacity before writing either side. The shared engine checks funds.
            if (Money::compare(Money::add((string) $to->wallet, $amount), '999999999999999.999') > 0) {
                throw new WalletException('تعذر استقبال المبلغ في حساب المستلم.', 'TRANSFER_UNAVAILABLE');
            }
            $debit = $this->debit($from->id, $amount, $reference.':out', 'تحويل إلى '.$to->name, [
                'kind' => 'transfer', 'recipient_id' => $to->id, 'counterparty_name' => $to->name,
            ]);
            $this->credit($to->id, $amount, $reference.':in', 'تحويل من '.$from->name, [
                'kind' => 'transfer', 'sender_id' => $from->id, 'counterparty_name' => $from->name,
            ]);

            return $debit;
        }, 3);
    }

    public function transactions(int $userId, array $filters = []): LengthAwarePaginator
    {
        $query = WalletTransaction::query()
            ->where('user_id', $userId)
            ->orderByDesc('id');

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        return $query->paginate((int) ($filters['per_page'] ?? 20));
    }

    /**
     * Shared credit/debit engine: transaction + row lock + idempotency.
     */
    private function apply(
        int $userId,
        string $type,
        string $amount,
        string $reference,
        ?string $description,
        array $metadata,
    ): WalletTransaction {
        $amount = Money::normalize($amount);

        if (! Money::isPositive($amount)) {
            throw WalletException::invalidAmount();
        }

        if ($reference === '') {
            throw new WalletException('مرجع العملية مطلوب.', 'MISSING_REFERENCE');
        }

        try {
            return DB::transaction(function () use ($userId, $type, $amount, $reference, $description, $metadata) {
                $existing = WalletTransaction::query()->where('reference', $reference)->first();
                if ($existing) {
                    return $existing; // idempotent replay
                }

                /** @var User|null $user */
                $user = User::query()->whereKey($userId)->lockForUpdate()->first();
                if (! $user) {
                    throw WalletException::userNotFound();
                }

                $before = Money::normalize((string) $user->wallet);

                if ($type === WalletTransaction::TYPE_CREDIT) {
                    $after = Money::add($before, $amount);
                } else {
                    $after = Money::sub($before, $amount);

                    if (Money::isNegative($after)) {
                        throw WalletException::insufficientBalance();
                    }
                }

                $user->wallet = $after;
                $user->save();

                return WalletTransaction::query()->create([
                    'user_id' => $user->id,
                    'type' => $type,
                    'amount' => $amount,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'reference' => $reference,
                    'description' => $description,
                    'metadata' => $metadata ?: null,
                ]);
            });
        } catch (QueryException $e) {
            // Lost the race to insert the unique reference: return the winner.
            if ($this->isUniqueViolation($e)) {
                $existing = WalletTransaction::query()->where('reference', $reference)->first();
                if ($existing) {
                    return $existing;
                }
            }

            throw $e;
        }
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = $e->errorInfo[1] ?? null;

        return in_array($sqlState, ['23000', '23505'], true)
            || $driverCode === 1062
            || str_contains(strtolower($e->getMessage()), 'unique');
    }
}
