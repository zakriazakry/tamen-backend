<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\RechargeCard;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminWalletTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashflow_fills_missing_days_and_keeps_credits_and_debits_separate(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(12));
        Sanctum::actingAs($this->superAdmin(), ['*'], 'admin');
        $user = User::factory()->create(['phone' => fake()->unique()->numerify('091#######'), 'national_id' => fake()->unique()->numerify('11990#######')]);
        foreach ([['credit', '125.250', now()], ['debit', '20.125', now()], ['credit', '999.000', now()->subDays(30)]] as [$type, $amount, $at]) {
            DB::table('wallet_transactions')->insert(['user_id' => $user->id, 'type' => $type, 'amount' => $amount, 'balance_before' => 0, 'balance_after' => 0, 'reference' => uniqid('analytics:'), 'created_at' => $at, 'updated_at' => $at]);
        }
        $response = $this->getJson('/api/v1/admin/wallet/statistics')->assertOk();
        $response->assertJsonCount(30, 'data.cashflow_daily')
            ->assertJsonPath('data.cashflow_daily.0.credits', '0.000')
            ->assertJsonPath('data.cashflow_daily.29.credits', '125.250')
            ->assertJsonPath('data.cashflow_daily.29.debits', '20.125')
            ->assertJsonPath('data.cashflow_daily.29.count', 2);
    }

    private function superAdmin(): AdminUser
    {
        return $this->adminWithRole('super_admin', 'root@test.ly');
    }

    private function readonlyAdmin(): AdminUser
    {
        return $this->adminWithRole('system_viewer', 'viewer@test.ly');
    }

    private function adminWithRole(string $roleName, string $email): AdminUser
    {
        $role = Role::query()->firstOrCreate(
            ['name' => $roleName],
            ['label_ar' => 'مدير', 'scope' => Role::SCOPE_SYSTEM],
        );

        $admin = AdminUser::query()->create([
            'name' => 'مدير النظام', 'email' => $email, 'password' => 'secret123', 'is_active' => true,
        ]);

        DB::table('admin_user_roles')->insert([
            'admin_user_id' => $admin->id, 'role_id' => $role->id,
            'insurance_company_id' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $admin;
    }

    public function test_admin_can_create_a_batch_of_cards(): void
    {
        Sanctum::actingAs($this->superAdmin(), ['*'], 'admin');

        $response = $this->postJson('/api/v1/admin/wallet/cards/batches', [
            'amount' => 50, 'quantity' => 5,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.batch.quantity', 5)
            ->assertJsonPath('data.batch.total_value', '250.000')
            ->assertJsonPath('data.batch.remaining_count', 5);

        $codes = $response->json('data.codes');
        $this->assertCount(5, $codes);
        $this->assertCount(5, array_unique($codes));

        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^\d{10}$/', $code);
            $this->assertDatabaseHas('recharge_cards', ['code_hash' => RechargeCard::hash($code)]);
            $this->assertDatabaseMissing('recharge_cards', ['code_hash' => $code]);
        }

        $this->assertSame(5, RechargeCard::query()->count());
    }

    public function test_batch_creation_respects_the_configured_limit(): void
    {
        Sanctum::actingAs($this->superAdmin(), ['*'], 'admin');

        $this->postJson('/api/v1/admin/wallet/cards/batches', ['amount' => 5, 'quantity' => 0])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR');
    }

    public function test_admin_can_list_and_show_batches(): void
    {
        Sanctum::actingAs($this->superAdmin(), ['*'], 'admin');

        $batchId = $this->postJson('/api/v1/admin/wallet/cards/batches', ['amount' => 20, 'quantity' => 3])
            ->json('data.batch.id');

        $this->getJson('/api/v1/admin/wallet/cards/batches')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $batchId);

        $this->getJson('/api/v1/admin/wallet/cards/batches/'.$batchId)
            ->assertOk()
            ->assertJsonCount(3, 'data.cards');
    }

    public function test_txt_export_contains_one_code_per_line(): void
    {
        Sanctum::actingAs($this->superAdmin(), ['*'], 'admin');

        $response = $this->postJson('/api/v1/admin/wallet/cards/batches', ['amount' => 50, 'quantity' => 4]);
        $batchId = $response->json('data.batch.id');
        $codes = $response->json('data.codes');

        $export = $this->get('/api/v1/admin/wallet/cards/batches/'.$batchId.'/export/txt');
        $export->assertOk()->assertHeader('X-Card-Count', '4');

        $lines = array_values(array_filter(explode("\n", trim($export->getContent()))));
        $this->assertCount(4, $lines);
        foreach ($lines as $line) {
            $this->assertMatchesRegularExpression('/^\d{10}$/', $line);
        }
        sort($lines);
        $sortedCodes = $codes;
        sort($sortedCodes);
        $this->assertSame($sortedCodes, $lines);
    }

    public function test_export_requires_the_export_permission(): void
    {
        Sanctum::actingAs($this->superAdmin(), ['*'], 'admin');
        $batchId = $this->postJson('/api/v1/admin/wallet/cards/batches', ['amount' => 5, 'quantity' => 1])
            ->json('data.batch.id');

        Sanctum::actingAs($this->readonlyAdmin(), ['*'], 'admin');
        $this->getJson('/api/v1/admin/wallet/cards/batches/'.$batchId.'/export/txt')->assertStatus(403);
    }

    public function test_statistics_summarise_issued_and_redeemed_values(): void
    {
        Sanctum::actingAs($this->superAdmin(), ['*'], 'admin');

        $this->postJson('/api/v1/admin/wallet/cards/batches', ['amount' => 50, 'quantity' => 5])->assertStatus(201);

        $this->getJson('/api/v1/admin/wallet/statistics')
            ->assertOk()
            ->assertJsonPath('data.cards_issued', 5)
            ->assertJsonPath('data.cards_unused', 5)
            ->assertJsonPath('data.issued_nominal_value', '250.000')
            ->assertJsonPath('data.redeemed_value', '0.000');
    }

    public function test_unused_card_can_be_disabled_but_used_card_cannot(): void
    {
        Sanctum::actingAs($this->superAdmin(), ['*'], 'admin');

        $batchId = $this->postJson('/api/v1/admin/wallet/cards/batches', ['amount' => 5, 'quantity' => 2])
            ->json('data.batch.id');
        $cardIds = collect($this->getJson('/api/v1/admin/wallet/cards/batches/'.$batchId)->json('data.cards'))
            ->pluck('id')->all();

        $this->postJson('/api/v1/admin/wallet/cards/'.$cardIds[0].'/disable')
            ->assertOk()
            ->assertJsonPath('data.status', 'disabled');

        RechargeCard::query()->whereKey($cardIds[1])->update(['status' => RechargeCard::STATUS_USED]);

        $this->postJson('/api/v1/admin/wallet/cards/'.$cardIds[1].'/disable')
            ->assertStatus(422)
            ->assertJsonPath('code', 'CARD_ALREADY_USED');
    }
}
