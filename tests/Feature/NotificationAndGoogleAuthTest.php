<?php

namespace Tests\Feature;

use App\Core\Services\FcmNotificationService;
use App\Models\User;
use App\Modules\Auth\Contracts\GoogleIdTokenVerifier;
use App\Modules\Customer\Models\Customer;
use App\Modules\Order\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationAndGoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_register_and_remove_fcm_token(): void
    {
        $firstUser = User::factory()->customer()->create();
        $secondUser = User::factory()->rider()->create();
        $token = str_repeat('fcm_token_sample_', 3);

        Sanctum::actingAs($firstUser, ['customer']);
        $this->postJson('/api/v1/fcm-token', ['token' => $token])
            ->assertOk()
            ->assertJsonPath('data.registered', true);

        $this->assertSame($token, $firstUser->fresh()->fcm_token);
        $this->assertNotNull($firstUser->fresh()->fcm_token_updated_at);

        // Switching to another account on the same device reassigns the token cleanly
        Sanctum::actingAs($secondUser, ['rider']);
        $this->postJson('/api/v1/fcm-token', ['token' => $token])
            ->assertOk()
            ->assertJsonPath('data.registered', true);

        $this->assertNull($firstUser->fresh()->fcm_token);
        $this->assertSame($token, $secondUser->fresh()->fcm_token);

        // Logout clears token
        $this->deleteJson('/api/v1/fcm-token')
            ->assertOk()
            ->assertJsonPath('data.registered', false);

        $this->assertNull($secondUser->fresh()->fcm_token);
    }

    public function test_fcm_notification_service_sends_v1_push_and_clears_unregistered_tokens(): void
    {
        Cache::flush();

        $opensslConfig = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        foreach ([
            dirname(PHP_BINARY).'/extras/ssl/openssl.cnf',
            dirname(PHP_BINARY).'/../extras/ssl/openssl.cnf',
            'C:/php/extras/ssl/openssl.cnf',
        ] as $candidate) {
            if (is_file($candidate)) {
                $opensslConfig['config'] = $candidate;
                break;
            }
        }

        $keyResource = openssl_pkey_new($opensslConfig);
        $this->assertNotFalse($keyResource);
        openssl_pkey_export($keyResource, $privateKeyPem, null, $opensslConfig);

        config()->set('services.firebase.project_id', 'gas-delevery');
        config()->set('services.firebase.client_email', 'firebase-adminsdk@gas-delevery.iam.gserviceaccount.com');
        config()->set('services.firebase.private_key', $privateKeyPem);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.test-access-token',
                'expires_in' => 3600,
            ], 200),
            'https://fcm.googleapis.com/v1/projects/gas-delevery/messages:send' => Http::sequence()
                ->push(['name' => 'projects/gas-delevery/messages/123'], 200)
                ->push([
                    'error' => [
                        'code' => 404,
                        'status' => 'NOT_FOUND',
                        'details' => [['errorCode' => 'UNREGISTERED']],
                    ],
                ], 404),
        ]);

        $rider = User::factory()->rider()->create([
            'fcm_token' => str_repeat('valid_device_token_', 3),
            'fcm_token_updated_at' => now(),
        ]);

        $service = app(FcmNotificationService::class);
        $this->assertTrue($service->isConfigured());

        $sent = $service->sendToUser(
            $rider,
            'New Order',
            'Order GD-1001 assigned',
            ['type' => 'rider_order_assigned', 'order_code' => 'GD-1001'],
            'gas_delivery_incoming_orders'
        );
        $this->assertTrue($sent);

        // Second send gets UNREGISTERED and clears the stale token automatically
        $sentSecond = $service->sendToUser($rider->fresh(), 'Test', 'Body');
        $this->assertFalse($sentSecond);
        $this->assertNull($rider->fresh()->fcm_token);
    }

    public function test_google_auth_persists_profile_metadata_and_dashboard_displays_it(): void
    {
        $this->app->bind(GoogleIdTokenVerifier::class, fn () => new class implements GoogleIdTokenVerifier
        {
            public function verify(string $idToken): array
            {
                return [
                    'sub' => 'google-uid-778899001122',
                    'email' => 'tanvir.google@example.com',
                    'email_verified' => true,
                    'name' => 'Tanvir Ahmed',
                    'picture' => 'https://lh3.googleusercontent.com/a/tanvir-avatar',
                ];
            }
        });

        $this->postJson('/api/v1/customer/auth/google', [
            'id_token' => str_repeat('g', 40),
            'device_name' => 'Pixel 9',
            'phone' => '01712345678',
        ])
            ->assertOk()
            ->assertJsonPath('data.customer.auth_provider', 'google')
            ->assertJsonPath('data.customer.google_connected', true)
            ->assertJsonPath('data.customer.google_avatar_url', 'https://lh3.googleusercontent.com/a/tanvir-avatar');

        $googleUser = User::where('email', 'tanvir.google@example.com')->firstOrFail();
        $googleUser->forceFill([
            'fcm_token' => str_repeat('fcm_live_tok_', 3),
            'fcm_token_updated_at' => now(),
        ])->save();

        $customer = Customer::where('user_id', $googleUser->id)->firstOrFail();
        $order = Order::factory()->create(['customer_id' => $customer->id]);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        // Customers index shows Google Auth badge & email
        $this->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Google Auth')
            ->assertSee('tanvir.google@example.com')
            ->assertSee('Push Active');

        // Customer detail shows full Google ID, avatar & push status
        $this->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Google Auth')
            ->assertSee('google-uid-778899001122')
            ->assertSee('https://lh3.googleusercontent.com/a/tanvir-avatar', false)
            ->assertSee('Push Active');

        // Employees/accounts index shows Google Auth column
        $this->get(route('admin.employees.index', ['role' => 'customer']))
            ->assertOk()
            ->assertSee('Google Auth')
            ->assertSee('Push Active');

        // Employee/account edit shows Google Auth & Push card with full Google ID
        $this->get(route('admin.employees.edit', $googleUser))
            ->assertOk()
            ->assertSee('google-uid-778899001122')
            ->assertSee('Google Auth');

        // Order detail shows customer Google Auth info
        $this->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Google Auth')
            ->assertSee('tanvir.google@example.com');
    }
}
