<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\RechargeCard;
use App\Models\RechargeCardBatch;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WalletApiTest extends TestCase
{
    use RefreshDatabase;

    private function customer(array $overrides = []): User
    {
        $user = User::query()->create(array_merge([
            'name' => 'عميل', 'phone' => '0911111111', 'national_id' => '119900000001',
            'email' => 'customer@test.ly', 'password' => 'secret123', 'status' => 'active',
        ], $overrides));

        Sanctum::actingAs($user, ['*'], 'customer');

        return $user;
    }

    private function makeCard(string $code, string $amount = '50'): RechargeCard
    {
        $batch = RechargeCardBatch::query()->create([
            'batch_number' => 'RCB-API-'.substr($code, -4), 'amount' => $amount, 'quantity' => 1,
        ]);

        return RechargeCard::query()->create([
            'batch_id' => $batch->id, 'code_hash' => RechargeCard::hash($code),
            'amount' => $amount, 'status' => RechargeCard::STATUS_UNUSED,
        ]);
    }

    public function test_wallet_endpoint_returns_the_balance(): void
    {
        $this->customer();

        $this->getJson('/api/v1/customer/wallet')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.balance', '0.000')
            ->assertJsonPath('data.currency', 'LYD');
    }

    public function test_recharge_with_a_valid_card_updates_the_balance(): void
    {
        $this->customer();
        $this->makeCard('5831049276', '50');

        $this->postJson('/api/v1/customer/wallet/recharge', ['code' => '5831049276'])
            ->assertOk()
            ->assertJsonPath('data.balance', '50.000')
            ->assertJsonPath('data.credited_amount', '50.000')
            ->assertJsonPath('data.transaction.type', 'credit');
    }

    public function test_recharge_with_the_same_card_twice_is_rejected(): void
    {
        $this->customer();
        $this->makeCard('1234567890', '50');

        $this->postJson('/api/v1/customer/wallet/recharge', ['code' => '1234567890'])->assertOk();

        $this->postJson('/api/v1/customer/wallet/recharge', ['code' => '1234567890'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'RECHARGE_CARD_USED');

        $this->assertSame('50.000', app(WalletService::class)->getBalance(User::first()));
    }

    public function test_recharge_rejects_a_malformed_code(): void
    {
        $this->customer();

        $this->postJson('/api/v1/customer/wallet/recharge', ['code' => '12ab'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['code']]);
    }

    public function test_transactions_are_listed_and_paginated(): void
    {
        $user = $this->customer();
        app(WalletService::class)->credit($user->id, '25', 'seed-1');

        $this->getJson('/api/v1/customer/wallet/transactions')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.amount', '25.000');
    }

    public function test_invoice_is_paid_from_the_wallet(): void
    {
        $user = $this->customer();
        app(WalletService::class)->credit($user->id, '100', 'seed-credit');
        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-PAY-1', 'user_id' => $user->id, 'amount' => '40',
            'currency' => 'LYD', 'status' => 'pending',
        ]);

        $this->postJson('/api/v1/customer/invoices/'.$invoice->id.'/pay')
            ->assertOk()
            ->assertJsonPath('data.payment.status', 'paid');

        $this->assertSame('60.000', app(WalletService::class)->getBalance($user));
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => 'paid']);
        $this->assertDatabaseHas('payments', ['invoice_id' => $invoice->id, 'provider' => 'wallet']);
        $this->assertDatabaseHas('wallet_transactions', ['reference' => 'invoice-payment:'.$invoice->id]);
    }

    public function test_invoice_payment_fails_when_the_balance_is_insufficient(): void
    {
        $user = $this->customer();
        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-PAY-2', 'user_id' => $user->id, 'amount' => '40',
            'currency' => 'LYD', 'status' => 'pending',
        ]);

        $this->postJson('/api/v1/customer/invoices/'.$invoice->id.'/pay')
            ->assertStatus(422)
            ->assertJsonPath('code', 'INSUFFICIENT_BALANCE');

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => 'pending']);
        $this->assertSame(0, WalletTransaction::query()->count());
    }

    public function test_invoice_cannot_be_paid_twice(): void
    {
        $user = $this->customer();
        app(WalletService::class)->credit($user->id, '100', 'seed-credit');
        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-PAY-3', 'user_id' => $user->id, 'amount' => '40',
            'currency' => 'LYD', 'status' => 'pending',
        ]);

        $this->postJson('/api/v1/customer/invoices/'.$invoice->id.'/pay')->assertOk();
        $this->postJson('/api/v1/customer/invoices/'.$invoice->id.'/pay')->assertStatus(422)
            ->assertJsonPath('code', 'ALREADY_PAID');

        $this->assertSame('60.000', app(WalletService::class)->getBalance($user));
        $this->assertSame(1, WalletTransaction::query()->where('reference', 'invoice-payment:'.$invoice->id)->count());
    }
}
