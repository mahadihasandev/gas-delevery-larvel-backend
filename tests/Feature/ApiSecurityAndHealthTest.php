<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiSecurityAndHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_standard_envelope_and_security_headers(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson(['success' => true, 'data' => ['status' => 'ok']])
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_unauthenticated_request_returns_json_401_without_redirect(): void
    {
        $this->get('/api/v1/rider/me')
            ->assertUnauthorized()
            ->assertJson(['success' => false, 'message' => 'Unauthenticated.']);
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $this->get('/api/does-not-exist')
            ->assertNotFound()
            ->assertJson(['success' => false, 'message' => 'Resource not found.']);
    }

    public function test_admin_token_cannot_use_rider_endpoints(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/v1/rider/me')->assertForbidden()->assertJsonPath('success', false);
    }

    public function test_deactivated_rider_is_blocked_immediately(): void
    {
        Sanctum::actingAs(User::factory()->rider()->inactive()->create());

        $this->getJson('/api/v1/rider/me')
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account has been deactivated.');
    }
}
