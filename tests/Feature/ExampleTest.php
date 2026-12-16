<?php

namespace Tests\Feature;

use App\Models\ApiErrorLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_root_renders_chrome_dark_mode_error_console_for_browsers(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('API Error Console')
            ->assertSee('#202124');
    }

    public function test_the_application_root_returns_api_status_json_for_json_clients(): void
    {
        $response = $this->getJson('/');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'ok');
    }

    public function test_api_errors_are_recorded_sanitized_and_visible_on_console(): void
    {
        // Trigger a 422 validation error with sensitive fields in the payload
        $this->postJson('/api/v1/auth/login', [
            'email' => 'not-an-email',
            'password' => 'super-secret-password',
        ])->assertUnprocessable();

        $log = ApiErrorLog::query()->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame(422, $log->status_code);
        $this->assertSame('/api/v1/auth/login', $log->path);
        $this->assertSame('[REDACTED]', $log->request_payload['password'] ?? null);

        // Verify the recorded error shows up in the Blade console at `/`
        $this->get('/')
            ->assertOk()
            ->assertSee('/api/v1/auth/login')
            ->assertDontSee('super-secret-password');

        // Verify Clear All empties the error log table
        $this->post('/errors/clear')->assertRedirect('/');
        $this->assertSame(0, ApiErrorLog::query()->count());
    }
}
