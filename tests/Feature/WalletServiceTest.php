<?php

namespace Tests\Feature;

use App\Exceptions\WalletException;
use App\Models\Invoice;
use App\Models\RechargeCard;
use App\Models\RechargeCardBatch;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletServiceTest extends TestCase
{
    use RefreshDatabase;

    private WalletService $wallet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wallet = app(WalletService::class);
    }

    private function user(string $nationalId = '119900000001'): User
    {
        return User::query()->create([
            'name' => 'عميل', 'phone' => '09'.substr($nationalId, -8), 'national_id' => $nationalId,
            'email' => $nationalId.'@test.ly', 'password' => 'secret123', 'status' => 'active',
        ]);
    }

    private function card(string $code, string $amount = '50'): RechargeCard
    {
        $batch = RechargeCardBatch::query()->create([
            'batch_number' => 'RCB-TEST-'.substr($code, -4), 'amount' => $amount, 'quantity' => 1,
        ]);

        return RechargeCard::query()->create([
            'batch_id' => $batch->id,
            'code_hash' => RechargeCard::hash($code),
            'amount' => $amount,
            'status' => RechargeCard::STATUS_UNUSED,
        ]);
    }

    public function test_credit_increases_balance_and_writes_the_ledger(): void
    {
        $user = $this->user();
        $tx = $this->wallet->credit($user->id, '25', 'ref-credit-1', 'إيداع');

        $this->assertSame('25.000', (string) $tx->amount);
        $this->assertSame('0.000', (string) $tx->balance_before);
        $this->assertSame('25.000', (string) $tx->balance_after);
        $this->assertSame('25.000', $this->wallet->getBalance($user));
    }

    public function test_debit_reduces_balance(): void
    {
        $user = $this->user();
        $this->wallet->credit($user->id, '100', 'ref-c');
        $tx = $this->wallet->debit($user->id, '40', 'ref-d', 'سحب');

        $this->assertSame('100.000', (string) $tx->balance_before);
        $this->assertSame('60.000', (string) $tx->balance_after);
        $this->assertSame('60.000', $this->wallet->getBalance($user));
    }

    public function test_debit_beyond_balance_is_rejected_and_rolls_back(): void
    {
        $user = $this->user();
        $this->wallet->credit($user->id, '10', 'ref-c');

        try {
            $this->wallet->debit($user->id, '11', 'ref-d-too-much');
            $this->fail('Expected WalletException');
        } catch (WalletException $e) {
            $this->assertSame('INSUFFICIENT_BALANCE', $e->errorCode);
        }

        $this->assertSame('10.000', $this->wallet->getBalance($user));
        $this->assertDatabaseMissing('wallet_transactions', ['reference' => 'ref-d-too-much']);
    }

    public function test_credit_is_idempotent_by_reference(): void
    {
        $user = $this->user();
        $first = $this->wallet->credit($user->id, '30', 'ref-same');
        $second = $this->wallet->credit($user->id, '30', 'ref-same');

        $this->assertSame($first->id, $second->id);
        $this->assertSame('30.000', $this->wallet->getBalance($user));
        $this->assertSame(1, WalletTransaction::query()->where('reference', 'ref-same')->count());
    }

    public function test_recharge_with_a_valid_card_credits_once(): void
    {
        $user = $this->user();
        $this->card('5831049276', '50');

        $this->wallet->rechargeWithCard($user, '5831049276');

        $this->assertSame('50.000', $this->wallet->getBalance($user));
        $this->assertDatabaseHas('recharge_cards', [
            'code_hash' => RechargeCard::hash('5831049276'),
            'status' => RechargeCard::STATUS_USED,
            'used_by' => $user->id,
        ]);
    }

    public function test_a_recharge_card_cannot_be_used_twice(): void
    {
        $user = $this->user();
        $this->card('1234567890', '50');

        $this->wallet->rechargeWithCard($user, '1234567890');

        try {
            $this->wallet->rechargeWithCard($user, '1234567890');
            $this->fail('Expected WalletException');
        } catch (WalletException $e) {
            $this->assertSame('RECHARGE_CARD_USED', $e->errorCode);
        }

        $this->assertSame('50.000', $this->wallet->getBalance($user));
        $this->assertSame(1, WalletTransaction::query()->where('user_id', $user->id)->count());
    }

    public function test_a_disabled_card_is_rejected(): void
    {
        $user = $this->user();
        $card = $this->card('2222222222', '20');
        $card->update(['status' => RechargeCard::STATUS_DISABLED]);

        try {
            $this->wallet->rechargeWithCard($user, '2222222222');
            $this->fail('Expected WalletException');
        } catch (WalletException $e) {
            $this->assertSame('RECHARGE_CARD_DISABLED', $e->errorCode);
        }

        $this->assertSame('0.000', $this->wallet->getBalance($user));
    }

    public function test_a_malformed_code_is_rejected_before_lookup(): void
    {
        $this->expectException(WalletException::class);
        $this->wallet->rechargeWithCard($this->user(), '12ab');
    }

    public function test_refund_of_a_wallet_paid_invoice_is_applied_once(): void
    {
        $user = $this->user();
        $this->wallet->credit($user->id, '100', 'ref-c');

        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-TEST-1', 'user_id' => $user->id, 'amount' => '80', 'currency' => 'LYD', 'status' => 'paid',
        ]);

        $this->wallet->debit($user->id, '80', 'invoice-payment:'.$invoice->id);

        $this->wallet->refundPaidInvoice($invoice);
        $this->wallet->refundPaidInvoice($invoice);

        $this->assertSame('100.000', $this->wallet->getBalance($user));
        $this->assertSame('refunded', $invoice->fresh()->status);
        $this->assertSame(1, WalletTransaction::query()->where('reference', 'refund:invoice:'.$invoice->id)->count());
    }

    public function test_invoice_paid_outside_the_wallet_is_not_refunded(): void
    {
        $user = $this->user();
        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-TEST-2', 'user_id' => $user->id, 'amount' => '80', 'currency' => 'LYD', 'status' => 'paid',
        ]);

        $this->assertNull($this->wallet->refundPaidInvoice($invoice));
        $this->assertSame('0.000', $this->wallet->getBalance($user));
        $this->assertSame('paid', $invoice->fresh()->status);
    }
}
