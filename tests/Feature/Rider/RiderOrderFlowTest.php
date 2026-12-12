<?php

namespace Tests\Feature\Rider;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Actions\CreateOrderAction;
use App\Modules\Order\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RiderOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $rider;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->admin()->create();
        $this->rider = User::factory()->rider()->create();
        $refill = Product::factory()->create(['current_price' => 1450]);
        $pipe = Product::factory()->accessory()->create(['current_price' => 350]);

        // 2 x 1450 + 350 = 3250 subtotal, + 50 delivery = 3300 total
        $this->order = app(CreateOrderAction::class)->execute([
            'customer' => ['name' => 'Ayesha', 'phone' => '01811000001', 'address' => 'House 12, Dhanmondi', 'area' => 'Dhanmondi'],
            'items' => [
                ['product_id' => $refill->id, 'quantity' => 2],
                ['product_id' => $pipe->id, 'quantity' => 1],
            ],
            'delivery_fee' => 50,
            'rider_id' => $this->rider->id,
        ], $admin);

        Sanctum::actingAs($this->rider, ['rider']);
    }

    public function test_order_is_created_with_locked_prices_and_totals(): void
    {
        $this->assertSame('assigned', $this->order->status->value);
        $this->assertEquals(3250.0, (float) $this->order->subtotal);
        $this->assertEquals(3300.0, (float) $this->order->total);
        $this->assertSame(2, $this->order->empty_cylinders_expected);
        $this->assertMatchesRegularExpression('/^GD-\d{6}-\d{4}$/', $this->order->code);

        // A later price change must not affect the existing order
        Product::query()->update(['current_price' => 9999]);
        $this->assertEquals(3300.0, (float) $this->order->fresh()->total);
    }

    public function test_rider_sees_only_his_active_orders(): void
    {
        $otherRider = User::factory()->rider()->create();
        Order::factory()->assignedTo($otherRider)->create();

        $response = $this->getJson('/api/v1/rider/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', $this->order->code)
            ->assertJsonPath('data.0.customer.phone', '01811000001')
            ->assertJsonCount(2, 'data.0.items');

        $this->assertEquals(3300, $response->json('data.0.totals.total'));
    }

    public function test_rider_cannot_open_another_riders_order(): void
    {
        $foreign = Order::factory()->assignedTo(User::factory()->rider()->create())->create();

        $this->getJson("/api/v1/rider/orders/{$foreign->code}")->assertNotFound();
        $this->postJson("/api/v1/rider/orders/{$foreign->code}/start")->assertNotFound();
    }

    public function test_full_cash_delivery_flow_updates_cash_in_hand(): void
    {
        $this->postJson("/api/v1/rider/orders/{$this->order->code}/start")
            ->assertOk()
            ->assertJsonPath('data.status', 'out_for_delivery');

        $this->postJson("/api/v1/rider/orders/{$this->order->code}/deliver", [
            'payment_method' => 'cash',
            'amount' => 3300,
            'empty_cylinders_received' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.payment.method', 'cash');

        $me = $this->getJson('/api/v1/rider/me')->assertOk();
        $this->assertEquals(3300, $me->json('data.cash_in_hand'));

        $summary = $this->getJson('/api/v1/rider/summary/today')
            ->assertOk()
            ->assertJsonPath('data.deliveries', 1)
            ->assertJsonPath('data.empty_cylinders_received', 2);
        $this->assertEquals(3300, $summary->json('data.cash_collected'));
    }

    public function test_bkash_delivery_requires_trx_id_and_waits_for_verification(): void
    {
        $url = "/api/v1/rider/orders/{$this->order->code}/deliver";

        $this->postJson($url, ['payment_method' => 'bkash', 'amount' => 3300])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['bkash_trx_id', 'bkash_sender']);

        $this->postJson($url, [
            'payment_method' => 'bkash',
            'amount' => 3300,
            'bkash_trx_id' => '9jk7abcd12',
            'bkash_sender' => '01811000001',
        ])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'pending_verification')
            ->assertJsonPath('data.payment.bkash_trx_id', '9JK7ABCD12');

        // bKash never counts as cash in hand
        $me = $this->getJson('/api/v1/rider/me')->assertOk();
        $this->assertEquals(0, $me->json('data.cash_in_hand'));
    }

    public function test_order_cannot_be_delivered_twice(): void
    {
        $url = "/api/v1/rider/orders/{$this->order->code}/deliver";

        $this->postJson($url, ['payment_method' => 'cash', 'amount' => 3300])->assertOk();

        $this->postJson($url, ['payment_method' => 'cash', 'amount' => 3300])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This order is already delivered.');
    }

    public function test_completed_orders_are_paginated(): void
    {
        $this->postJson("/api/v1/rider/orders/{$this->order->code}/deliver", ['payment_method' => 'cash', 'amount' => 3300]);

        $this->getJson('/api/v1/rider/orders?status=completed')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.items.0.status', 'delivered');
    }

    public function test_rider_can_reject_assigned_order_and_return_it_to_pending(): void
    {
        $this->postJson("/api/v1/rider/orders/{$this->order->code}/reject", [
            'reason' => 'Too far right now',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        $fresh = $this->order->fresh();
        $this->assertSame('pending', $fresh->status->value);
        $this->assertNull($fresh->rider_id);
        $this->assertNull($fresh->assigned_at);
        $this->assertStringContainsString('Too far right now', (string) $fresh->rider_notes);

        // Rider no longer sees the rejected order in active queue
        $this->getJson('/api/v1/rider/orders')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_rider_cannot_reject_order_already_out_for_delivery(): void
    {
        $this->postJson("/api/v1/rider/orders/{$this->order->code}/start")->assertOk();

        $this->postJson("/api/v1/rider/orders/{$this->order->code}/reject")
            ->assertUnprocessable();
    }
}
