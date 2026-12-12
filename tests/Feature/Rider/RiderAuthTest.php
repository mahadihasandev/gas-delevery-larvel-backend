<?php

namespace Tests\Feature\Rider;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiderAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_rider_logs_in_with_phone_and_gets_a_token(): void
    {
        User::factory()->rider()->create(['phone' => '01710000001', 'password' => 'Rider@123']);

        $this->postJson('/api/v1/rider/auth/login', [
            'phone' => '+880 1710-000001', // normalized server-side
            'password' => 'Rider@123',
            'device_name' => 'Pixel 8',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.rider.phone', '01710000001')
            ->assertJsonStructure(['data' => ['token', 'expires_at', 'rider' => ['id', 'name', 'is_on_duty', 'cash_in_hand']]]);
    }

    public function test_wrong_password_returns_generic_validation_error(): void
    {
        User::factory()->rider()->create(['phone' => '01710000001', 'password' => 'Rider@123']);

        $this->postJson('/api/v1/rider/auth/login', [
            'phone' => '01710000001',
            'password' => 'wrong',
            'device_name' => 'Pixel 8',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'Phone number or password is incorrect.');
    }

    public function test_admin_cannot_log_in_to_rider_app(): void
    {
        User::factory()->admin()->create(['phone' => '01700000001', 'password' => 'Admin@12345']);

        $this->postJson('/api/v1/rider/auth/login', [
            'phone' => '01700000001',
            'password' => 'Admin@12345',
            'device_name' => 'Pixel 8',
        ])->assertUnprocessable();
    }

    public function test_login_is_rate_limited(): void
    {
        $payload = ['phone' => '01710000009', 'password' => 'x', 'device_name' => 'd'];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/rider/auth/login', $payload)->assertUnprocessable();
        }

        $this->postJson('/api/v1/rider/auth/login', $payload)->assertTooManyRequests();
    }

    public function test_logout_revokes_the_token(): void
    {
        $rider = User::factory()->rider()->create();
        $token = $rider->createToken('Pixel 8', ['rider'])->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/rider/auth/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
