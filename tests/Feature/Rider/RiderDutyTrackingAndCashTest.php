<?php

namespace Tests\Feature\Rider;

use App\Models\User;
use App\Modules\Catalog\Actions\UpdateProductPricesAction;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Actions\ReviewBkashPaymentAction;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Rider\Actions\SettleRiderCashAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RiderDutyTrackingAndCashTest extends TestCase
{
    use RefreshDatabase;

    public function test_duty_toggle_and_location_batch_updates_last_position(): void
    {
        $rider = User::factory()->rider()->create();
        Sanctum::actingAs($rider, ['rider']);

        $points = ['points' => [
            ['lat' => 23.7461, 'lng' => 90.3742, 'recorded_at' => now()->subSeconds(30)->toIso8601String()],
            ['lat' => 23.7470, 'lng' => 90.3750, 'speed' => 5.2],
        ]];

        // Location is rejected while off duty
        $this->postJson('/api/v1/rider/locations', $points)->assertUnprocessable();

        $this->postJson('/api/v1/rider/duty/start')->assertOk()->assertJsonPath('data.is_on_duty', true);
        $this->postJson('/api/v1/rider/locations', $points)->assertOk()->assertJsonPath('data.saved', 2);

        $rider->refresh();
        $this->assertEqualsWithDelta(23.7470, $rider->last_lat, 0.00001);
        $this->assertDatabaseCount('rider_locations', 2);

        $this->postJson('/api/v1/rider/duty/end')->assertOk()->assertJsonPath('data.is_on_duty', false);
    }

    public function test_location_batch_is_validated(): void
    {
        Sanctum::actingAs(User::factory()->rider()->create(['is_on_duty' => true]), ['rider']);

        $this->postJson('/api/v1/rider/locations', ['points' => [['lat' => 200, 'lng' => 90]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['points.0.lat']);
    }

    public function test_settlement_moves_cash_in_hand_to_zero(): void
    {
        $admin = User::factory()->admin()->create();
        $rider = User::factory()->rider()->create();

        foreach ([1450, 2900] as $amount) {
            Payment::create([
                'order_id' => Order::factory()->create()->id,
                'method' => PaymentMethod::Cash,
                'amount' => $amount,
                'status' => PaymentStatus::Collected,
                'collected_by' => $rider->id,
                'collected_at' => now(),
            ]);
        }

        $this->assertEquals(4350.0, $rider->cashInHand());

        $settlement = app(SettleRiderCashAction::class)->execute($rider, $admin, 'Evening handover');

        $this->assertEquals(4350.0, (float) $settlement->amount);
        $this->assertSame(2, $settlement->payments_count);
        $this->assertEquals(0.0, $rider->cashInHand());
    }

    public function test_bkash_verification_marks_order_paid(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->create(['payment_status' => 'pending_verification', 'status' => 'delivered']);
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => PaymentMethod::Bkash,
            'amount' => 1450,
            'status' => PaymentStatus::PendingVerification,
            'bkash_trx_id' => 'ABCD123456',
        ]);

        app(ReviewBkashPaymentAction::class)->verify($payment, $admin);

        $this->assertSame('paid', $order->fresh()->payment_status->value);
        $this->assertEquals(1450.0, (float) $order->fresh()->amount_paid);
    }

    public function test_daily_price_update_keeps_history_and_busts_cache(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['current_price' => 1450, 'price_updated_at' => now()->subDay()]);

        Sanctum::actingAs(User::factory()->rider()->create(), ['rider']);
        $this->getJson('/api/v1/products')->assertJsonPath('data.0.price', 1450); // warms cache

        $updated = app(UpdateProductPricesAction::class)->execute([$product->id => 1480], $admin);

        $this->assertSame(1, $updated);
        $this->assertDatabaseHas('product_prices', ['product_id' => $product->id, 'price' => 1480, 'previous_price' => 1450]);
        $this->getJson('/api/v1/products')->assertJsonPath('data.0.price', 1480);
    }
}
