<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LibyanNationalIdValidationTest extends TestCase
{
    use RefreshDatabase;

    private function registrationPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'عميل تجريبي',
            'phone' => '0911111111',
            'national_id' => '119900000001',
            'email' => 'customer@test.ly',
            'password' => 'secret123',
        ], $overrides);
    }

    private function makeCustomer(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'عميل',
            'phone' => '0911111111',
            'national_id' => '119900000001',
            'password' => 'secret123',
            'status' => 'active',
        ], $overrides));
    }

    public function test_register_accepts_a_valid_male_national_id(): void
    {
        $this->postJson('/api/v1/customer/auth/register', $this->registrationPayload())
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.national_id', '119900000001');
    }

    public function test_register_accepts_a_valid_female_national_id(): void
    {
        $this->postJson('/api/v1/customer/auth/register', $this->registrationPayload([
            'national_id' => '219950000002',
        ]))
            ->assertStatus(201)
            ->assertJsonPath('data.user.national_id', '219950000002');
    }

    public static function invalidNationalIds(): array
    {
        return [
            'too short' => ['11990000001'],
            'too long' => ['1199000000012'],
            'bad prefix 0' => ['019900000001'],
            'bad prefix 3' => ['319900000001'],
            'letters' => ['11990000000A'],
            'symbols' => ['11990000-001'],
            'future birth year' => ['1'.((int) date('Y') + 1).'0000000'],
            'unreasonable birth year' => ['100000000001'],
        ];
    }

    #[DataProvider('invalidNationalIds')]
    public function test_register_rejects_each_invalid_shape(string $nationalId): void
    {
        $this->postJson('/api/v1/customer/auth/register', $this->registrationPayload([
            'national_id' => $nationalId,
        ]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['national_id']]);
    }

    public function test_register_rejects_a_missing_national_id(): void
    {
        $payload = $this->registrationPayload();
        unset($payload['national_id']);

        $this->postJson('/api/v1/customer/auth/register', $payload)
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['national_id']]);
    }

    public function test_register_rejects_a_missing_email(): void
    {
        $payload = $this->registrationPayload();
        unset($payload['email']);

        $this->postJson('/api/v1/customer/auth/register', $payload)
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_register_rejects_a_duplicate_national_id(): void
    {
        $this->makeCustomer(['phone' => '0922222222']);

        $this->postJson('/api/v1/customer/auth/register', $this->registrationPayload([
            'phone' => '0933333333',
            'email' => 'other@test.ly',
        ]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['national_id']]);
    }

    public function test_profile_update_rejects_an_invalid_national_id(): void
    {
        Sanctum::actingAs($this->makeCustomer(), ['*'], 'customer');

        $this->patchJson('/api/v1/customer/me', ['national_id' => '11990000001'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['national_id']]);
    }

    public function test_profile_update_accepts_a_valid_national_id(): void
    {
        $user = $this->makeCustomer();

        Sanctum::actingAs($user, ['*'], 'customer');

        $this->patchJson('/api/v1/customer/me', ['national_id' => '219950000002'])
            ->assertOk()
            ->assertJsonPath('data.national_id', '219950000002');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'national_id' => '219950000002']);
    }

    public function test_profile_update_leaves_national_id_untouched_when_omitted(): void
    {
        $user = $this->makeCustomer();

        Sanctum::actingAs($user, ['*'], 'customer');

        $this->patchJson('/api/v1/customer/me', ['name' => 'اسم جديد'])->assertOk();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'national_id' => '119900000001']);
    }
}
