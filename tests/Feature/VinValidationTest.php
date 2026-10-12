<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VinValidationTest extends TestCase
{
    use RefreshDatabase;

    private function vehiclePayload(array $overrides = []): array
    {
        return array_merge([
            'make' => 'Daewoo',
            'model' => 'Lanos',
            'year' => 2010,
            'color' => 'أبيض',
            'plate_number' => '5-12345',
            'vin' => 'KLAJA69E4AK739937',
        ], $overrides);
    }

    private function actingCustomer(): User
    {
        $user = User::query()->create([
            'name' => 'عميل',
            'phone' => '0911111111',
            'national_id' => '119900000001',
            'email' => 'customer@test.ly',
            'password' => 'secret123',
            'status' => 'active',
        ]);

        Sanctum::actingAs($user, ['*'], 'customer');

        return $user;
    }

    public function test_vehicle_store_accepts_a_valid_vin(): void
    {
        $this->actingCustomer();

        $this->postJson('/api/v1/customer/vehicles', $this->vehiclePayload())
            ->assertStatus(201)
            ->assertJsonPath('data.vin', 'KLAJA69E4AK739937');
    }

    public function test_vehicle_store_rejects_a_vin_with_a_wrong_check_digit(): void
    {
        $this->actingCustomer();

        $this->postJson('/api/v1/customer/vehicles', $this->vehiclePayload([
            'vin' => 'KLAJA69EDAK739937',
        ]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['vin']]);
    }

    public function test_vehicle_store_accepts_a_missing_vin(): void
    {
        $this->actingCustomer();

        $payload = $this->vehiclePayload();
        unset($payload['vin']);

        $this->postJson('/api/v1/customer/vehicles', $payload)->assertStatus(201);
    }

    public static function invalidVins(): array
    {
        return [
            'too short' => ['KLAJA69EDAK73993'],
            'too long' => ['KLAJA69EDAK7399371'],
            'letter I' => ['IAAAAAAAAAAAAAAAA'],
            'letter O' => ['OAAAAAAAAAAAAAAAA'],
            'letter Q' => ['QAAAAAAAAAAAAAAAA'],
            'symbols' => ['KLAJA69ED-K739937'],
        ];
    }

    #[DataProvider('invalidVins')]
    public function test_vehicle_store_rejects_an_invalid_vin(string $vin): void
    {
        $this->actingCustomer();

        $this->postJson('/api/v1/customer/vehicles', $this->vehiclePayload(['vin' => $vin]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['vin']]);
    }
}
