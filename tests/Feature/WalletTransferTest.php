<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WalletTransferTest extends TestCase
{
    use RefreshDatabase;

    private function accounts(): array
    {
        $sender = User::query()->create(['name' => 'مرسل', 'phone' => '0911111111', 'national_id' => '119900000001', 'password' => 'secret123', 'status' => 'active']);
        $recipient = User::query()->create(['name' => 'مستلم', 'phone' => '0922222222', 'national_id' => '119900000002', 'password' => 'secret123', 'status' => 'active']);
        app(WalletService::class)->credit($sender->id, '100', 'seed');
        Sanctum::actingAs($sender, ['*'], 'customer');

        return [$sender, $recipient];
    }

    private function payload(User $recipient): array
    {
        return ['recipient_id' => $recipient->id, 'amount' => '12.345', 'password' => 'secret123', 'idempotency_key' => (string) Str::uuid()];
    }

    public function test_transfer_requires_a_customer_session(): void
    {
        $this->postJson('/api/v1/customer/wallet/transfer', [])->assertUnauthorized();
        $this->postJson('/api/v1/customer/wallet/recipient', ['phone' => '0922222222'])->assertUnauthorized();
    }

    public function test_transfer_commits_exact_balances_and_two_linked_entries_once(): void
    {
        [$sender, $recipient] = $this->accounts();
        $payload = $this->payload($recipient);
        $this->postJson('/api/v1/customer/wallet/recipient', ['phone' => $recipient->phone])->assertOk()->assertJsonPath('data.id', $recipient->id);
        $first = $this->postJson('/api/v1/customer/wallet/transfer', $payload)->assertOk()->assertJsonPath('data.balance', '87.655');
        $this->postJson('/api/v1/customer/wallet/transfer', $payload)->assertOk()->assertJsonPath('data.transaction.id', $first->json('data.transaction.id'));
        $this->assertSame('12.345', app(WalletService::class)->getBalance($recipient));
        $this->assertSame(3, WalletTransaction::count());
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $recipient->id, 'type' => 'credit', 'balance_before' => 0, 'balance_after' => '12.345']);
        $payload['amount'] = '13';
        $this->postJson('/api/v1/customer/wallet/transfer', $payload)->assertStatus(409);
        $this->assertSame('87.655', app(WalletService::class)->getBalance($sender));
    }

    public function test_invalid_transfers_leave_both_accounts_unchanged(): void
    {
        [$sender, $recipient] = $this->accounts();
        $this->withoutMiddleware(ThrottleRequests::class);
        foreach ([['amount' => '101'], ['amount' => '0'], ['amount' => '-1'], ['amount' => '0.0001'], ['amount' => '1e2'], ['password' => 'wrong'], ['recipient_id' => $sender->id], ['recipient_id' => 999999]] as $change) {
            $this->postJson('/api/v1/customer/wallet/transfer', array_merge($this->payload($recipient), $change))->assertStatus(422);
        }
        $this->assertSame('100.000', app(WalletService::class)->getBalance($sender));
        $this->assertSame('0.000', app(WalletService::class)->getBalance($recipient));
        $this->assertSame(1, WalletTransaction::count());
    }

    public function test_inactive_and_self_recipient_lookup_is_rejected(): void
    {
        [$sender, $recipient] = $this->accounts();
        $this->postJson('/api/v1/customer/wallet/recipient', ['phone' => $sender->phone])->assertStatus(422);
        $recipient->update(['status' => 'inactive']);
        $this->postJson('/api/v1/customer/wallet/recipient', ['phone' => $recipient->phone])->assertStatus(422);
        $this->postJson('/api/v1/customer/wallet/transfer', $this->payload($recipient))->assertStatus(422);
    }

    public function test_credit_failure_rolls_back_the_sender_debit(): void
    {
        [$sender, $recipient] = $this->accounts();
        $key = (string) Str::uuid();
        // A failure in the second ledger write must roll back the first one.
        WalletTransaction::creating(function ($entry) {
            if (($entry->metadata['kind'] ?? null) === 'transfer' && $entry->type === 'credit') {
                throw new \RuntimeException('simulated write failure');
            }
        });
        try {
            app(WalletService::class)->transfer($sender, $recipient->id, '10', $key);
            $this->fail('Expected the credit write to fail');
        } catch (\RuntimeException $error) {
            $this->assertSame('simulated write failure', $error->getMessage());
        } finally {
            WalletTransaction::flushEventListeners();
        }
        $this->assertSame('100.000', app(WalletService::class)->getBalance($sender));
        $this->assertSame('0.000', app(WalletService::class)->getBalance($recipient));
        $this->assertSame(1, WalletTransaction::count());
    }
}
