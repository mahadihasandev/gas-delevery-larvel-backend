<?php

namespace Tests\Feature\Customer;

use App\Models\User;
use App\Modules\Auth\Contracts\GoogleIdTokenVerifier;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Actions\AssignRiderAction;
use App\Modules\Order\Actions\DeliverOrderAction;
use App\Modules\Order\Actions\StartDeliveryAction;
use App\Modules\Order\Models\Order;
use Database\Seeders\CatalogSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerAuthAndOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_returns_all_seven_brands_and_products(): void
    {
        $this->seed(CatalogSeeder::class);

        $response = $this->getJson('/api/v1/catalog')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(7, 'data.brands');

        $brandNames = collect($response->json('data.brands'))->pluck('name')->all();
        $this->assertContains('Bashundhara LP Gas', $brandNames);
        $this->assertContains('Omera LPG', $brandNames);
        $this->assertContains('LAUGFS Gas', $brandNames);
        $this->assertContains('Totalgaz', $brandNames);
        $this->assertContains('Jamuna Gas', $brandNames);
        $this->assertContains('Fresh LPG (Meghna Group of Industries)', $brandNames);
        $this->assertContains('BM LP Gas', $brandNames);
    }

    public function test_unified_login_automatically_detects_rider_vs_customer_by_email(): void
    {
        User::factory()->rider()->create([
            'name' => 'Rahim',
            'email' => 'rahim@gasdelivery.test',
            'password' => 'Rider@123',
        ]);

        User::factory()->customer()->create([
            'name' => 'Ayesha',
            'email' => 'ayesha@example.com',
            'password' => 'Customer@123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'rahim@gasdelivery.test',
            'password' => 'Rider@123',
            'device_name' => 'Galaxy S23',
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'rider')
            ->assertJsonPath('data.rider.name', 'Rahim');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ayesha@example.com',
            'password' => 'Customer@123',
            'device_name' => 'Galaxy S23',
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'customer')
            ->assertJsonPath('data.customer.email', 'ayesha@example.com');
    }

    public function test_customer_registration_sends_verification_email_and_signed_link_verifies(): void
    {
        Notification::fake();

        $register = $this->postJson('/api/v1/customer/auth/register', [
            'name' => 'Nadia Karim',
            'email' => 'nadia@example.com',
            'phone' => '+880 1812-345678',
            'password' => 'Secret@123',
            'address' => 'House 10, Road 4, Dhanmondi',
            'area' => 'Dhanmondi',
            'lat' => 23.7465,
            'lng' => 90.3760,
            'device_name' => 'Pixel 8',
        ])
            ->assertCreated()
            ->assertJsonPath('data.customer.email_verified', false)
            ->assertJsonPath('data.customer.phone', '01812345678')
            ->assertJsonPath('data.customer.lat', 23.7465)
            ->assertJsonPath('data.customer.lng', 90.376);

        $user = User::where('email', 'nadia@example.com')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);

        // Unverified customer CAN immediately place an order & track it live without verifying email
        $product = Product::factory()->create(['current_price' => 1450]);
        $token = $register->json('data.token');

        $orderRes = $this->withToken($token)->postJson('/api/v1/customer/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'cash',
            'phone' => '+8801812345678',
            'address' => 'House 10, Road 4, Dhanmondi',
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.payment_method', 'cash');

        $orderCode = $orderRes->json('data.code');

        // Live tracking endpoint works immediately for unverified customers too
        $this->withToken($token)
            ->getJson("/api/v1/customer/orders/{$orderCode}/tracking")
            ->assertOk()
            ->assertJsonPath('data.order_code', $orderCode);

        // Signed email verification link still works optionally
        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
        );

        $this->get($verifyUrl)->assertOk()->assertSee('Email Verified');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_google_sign_in_creates_verified_customer_and_returns_token(): void
    {
        $this->app->bind(GoogleIdTokenVerifier::class, fn () => new class implements GoogleIdTokenVerifier
        {
            public function verify(string $idToken): array
            {
                return [
                    'sub' => 'google-sub-99999',
                    'email' => 'googleuser@example.com',
                    'email_verified' => true,
                    'name' => 'Google Customer',
                ];
            }
        });

        $this->postJson('/api/v1/customer/auth/google', [
            'id_token' => str_repeat('x', 40),
            'device_name' => 'Galaxy S23',
        ])
            ->assertOk()
            ->assertJsonPath('data.customer.email', 'googleuser@example.com')
            ->assertJsonPath('data.customer.email_verified', true);
    }

    public function test_customer_bkash_order_and_live_tracking_privacy(): void
    {
        $customerUser = User::factory()->customer()->create(['email_verified_at' => now()]);
        $rider = User::factory()->rider()->create([
            'is_on_duty' => true,
            'last_lat' => 23.7465,
            'last_lng' => 90.3760,
            'last_location_at' => now(),
        ]);
        $product = Product::factory()->create(['current_price' => 1460]);

        Sanctum::actingAs($customerUser, ['customer']);

        $created = $this->postJson('/api/v1/customer/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payment_method' => 'bkash',
            'bkash_trx_id' => 'TRX99887766',
            'bkash_sender' => '01811223344',
            'phone' => '01811223344',
            'address' => 'Flat 5A, Uttara Sector 7',
            'area' => 'Uttara',
            'lat' => 23.8724,
            'lng' => 90.3984,
        ])
            ->assertCreated()
            ->assertJsonPath('data.payment_status', 'pending_verification')
            ->assertJsonPath('data.empty_cylinders_expected', 2);

        $orderCode = $created->json('data.code');
        $order = Order::where('code', $orderCode)->firstOrFail();

        // Before rider assigned: tracking is inactive
        $this->getJson("/api/v1/customer/orders/{$orderCode}/tracking")
            ->assertOk()
            ->assertJsonPath('data.tracking_active', false)
            ->assertJsonPath('data.rider', null);

        // Assign & start delivery: live tracking reveals rider location
        app(AssignRiderAction::class)->execute($order, $rider);
        app(StartDeliveryAction::class)->execute($order->fresh());

        $this->getJson("/api/v1/customer/orders/{$orderCode}/tracking")
            ->assertOk()
            ->assertJsonPath('data.tracking_active', true)
            ->assertJsonPath('data.rider.name', $rider->name)
            ->assertJsonPath('data.rider.lat', 23.7465);

        // Once delivered: rider GPS is hidden again for privacy
        app(DeliverOrderAction::class)->execute($order->fresh(), $rider, [
            'payment_method' => 'cash',
            'amount' => 2920,
        ]);

        $this->getJson("/api/v1/customer/orders/{$orderCode}/tracking")
            ->assertOk()
            ->assertJsonPath('data.tracking_active', false)
            ->assertJsonPath('data.rider', null);
    }

    public function test_customer_cannot_access_another_customers_order(): void
    {
        $owner = User::factory()->customer()->create(['email_verified_at' => now()]);
        $intruder = User::factory()->customer()->create(['email_verified_at' => now()]);
        $product = Product::factory()->create(['current_price' => 1450]);

        Sanctum::actingAs($owner, ['customer']);
        $code = $this->postJson('/api/v1/customer/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'cash',
            'phone' => '01819999991',
            'address' => 'House 1, Gulshan',
        ])->assertCreated()->json('data.code');

        Sanctum::actingAs($intruder, ['customer']);
        $this->getJson("/api/v1/customer/orders/{$code}")->assertNotFound();
        $this->getJson("/api/v1/customer/orders/{$code}/tracking")->assertNotFound();
    }
}
