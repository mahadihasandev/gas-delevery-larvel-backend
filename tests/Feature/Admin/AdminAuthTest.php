<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.orders.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.tracking.data'))->assertRedirect(route('admin.login'));
    }

    public function test_rider_gets_403_on_admin_pages(): void
    {
        $rider = User::factory()->rider()->create();

        $this->actingAs($rider)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($rider)
            ->get(route('admin.orders.index'))
            ->assertForbidden();

        $this->actingAs($rider)
            ->get(route('admin.tracking.data'))
            ->assertForbidden();
    }

    public function test_deactivated_admin_gets_403(): void
    {
        $admin = User::factory()->admin()->inactive()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_can_login_and_logout_with_session_regeneration(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'owner@gasdelivery.test',
            'password' => 'Admin@12345',
        ]);

        $this->get(route('admin.login'))->assertOk()->assertSee('Dashboard Sign In');

        $oldSessionId = session()->getId();

        $this->post(route('admin.login.store'), [
            'email' => 'OWNER@gasdelivery.test',
            'password' => 'Admin@12345',
            'remember' => '1',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertNotSame($oldSessionId, session()->getId());

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_admin_login_is_rate_limited(): void
    {
        User::factory()->admin()->create([
            'email' => 'rate@gasdelivery.test',
            'password' => 'Admin@12345',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('admin.login'))
                ->post(route('admin.login.store'), [
                    'email' => 'rate@gasdelivery.test',
                    'password' => 'WrongPassword',
                ])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('admin.login.store'), [
            'email' => 'rate@gasdelivery.test',
            'password' => 'WrongPassword',
        ])->assertTooManyRequests();
    }

    public function test_rider_cannot_login_via_admin_login_form(): void
    {
        User::factory()->rider()->create([
            'email' => 'rider@gasdelivery.test',
            'password' => 'Rider@123',
        ]);

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => 'rider@gasdelivery.test',
                'password' => 'Rider@123',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
