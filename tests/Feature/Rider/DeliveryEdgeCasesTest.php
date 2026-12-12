<?php

namespace Tests\Feature\Rider;

use App\Models\User;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Actions\AssignRiderAction;
use App\Modules\Order\Actions\CreateCustomerOrderAction;
use App\Modules\Order\Enums\OrderPaymentStatus;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Payment\Actions\ReviewBkashPaymentAction;
use App\Modules\Payment\Enums\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_starting_delivery_auto_enables_rider_duty_and_accepts_gps_immediately(): void
    {
        [$customerUser, $rider, $product] = $this->seedFixture();

        $order = app(CreateCustomerOrderAction::class)->execute($customerUser, [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'cash',
            'phone' => '01811000011',
            'address' => 'House 8, Road 5, Dhanmondi',
            'area' => 'Dhanmondi',
        ]);

        // Coordinates auto-resolved for Dhanmondi even when client sent no GPS
        $this->assertNotNull($order->delivery_lat);
        $this->assertNotNull($order->delivery_lng);

        app(AssignRiderAction::class)->execute($order, $rider);
        $this->assertFalse($rider->fresh()->is_on_duty);

        // Rider starts delivery without tapping Go On Duty first
        $this->actingAs($rider, 'sanctum')
            ->postJson("/api/v1/rider/orders/{$order->code}/start")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::OutForDelivery->value);

        $this->assertTrue($rider->fresh()->is_on_duty);

        // Rider GPS upload is now accepted immediately (no 422 off-duty error)
        $this->actingAs($rider->fresh(), 'sanctum')
            ->postJson('/api/v1/rider/locations', [
                'points' => [[
                    'lat' => 23.7510,
                    'lng' => 90.3780,
                    'accuracy' => 10,
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('data.saved', 1);
    }

    public function test_rider_can_complete_prepaid_and_pending_upfront_bkash_orders_without_duplicate_payment(): void
    {
        [$customerUser, $rider, $product] = $this->seedFixture();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        // 1. Upfront bKash verified before delivery (already Paid, amount_due = 0)
        $order1 = app(CreateCustomerOrderAction::class)->execute($customerUser, [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'bkash',
            'bkash_trx_id' => 'PREPAID991',
            'bkash_sender' => '01811000011',
            'phone' => '01811000011',
            'address' => 'House 8, Road 5, Dhanmondi',
            'area' => 'Dhanmondi',
        ]);
        app(ReviewBkashPaymentAction::class)->verify($order1->latestPayment, $admin);
        app(AssignRiderAction::class)->execute($order1, $rider);

        $this->actingAs($rider, 'sanctum')
            ->postJson("/api/v1/rider/orders/{$order1->code}/deliver", [
                'use_existing_payment' => true,
                'payment_method' => 'bkash',
                'amount' => 0,
                'empty_cylinders_received' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Delivered->value)
            ->assertJsonPath('data.payment_status', OrderPaymentStatus::Paid->value);

        $this->assertSame(1, $order1->payments()->count());
        $this->assertEquals(0.0, $rider->fresh()->cashInHand());

        // 2. Upfront bKash pending verification, customer decides to pay Cash at door
        $order2 = app(CreateCustomerOrderAction::class)->execute($customerUser, [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'bkash',
            'bkash_trx_id' => 'PENDING882',
            'bkash_sender' => '01811000011',
            'phone' => '01811000011',
            'address' => 'House 9, Road 6, Mirpur',
            'area' => 'Mirpur',
        ]);
        $oldPayment = $order2->latestPayment;
        app(AssignRiderAction::class)->execute($order2, $rider);

        $this->actingAs($rider, 'sanctum')
            ->postJson("/api/v1/rider/orders/{$order2->code}/deliver", [
                'payment_method' => 'cash',
                'amount' => 1450,
                'empty_cylinders_received' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('data.payment_status', OrderPaymentStatus::Paid->value);

        // Superseded unverified bKash payment is cleanly closed so it won't clog admin queue
        $this->assertSame(PaymentStatus::Rejected, $oldPayment->fresh()->status);
        $this->assertEquals(1450.0, $rider->fresh()->cashInHand());
    }

    /** @return array{0: User, 1: User, 2: Product} */
    private function seedFixture(): array
    {
        $customerUser = User::factory()->create([
            'role' => 'customer',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $rider = User::factory()->create([
            'role' => 'rider',
            'is_active' => true,
            'is_on_duty' => false,
        ]);
        $brand = Brand::create(['name' => 'Bashundhara LP Gas', 'slug' => 'bashundhara-lp-gas', 'is_active' => true]);
        $product = Product::create([
            'brand_id' => $brand->id,
            'type' => ProductType::Refill,
            'name' => '12 kg Refill Cylinder',
            'sku' => 'BASH-12KG-REFILL',
            'size_kg' => 12,
            'current_price' => 1450,
            'price_updated_at' => now(),
            'is_active' => true,
        ]);

        return [$customerUser, $rider, $product];
    }
}
