<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customer\Models\Customer;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_create_order_through_dashboard(): void
    {
        $refill = Product::factory()->create(['current_price' => 1450]);
        $pipe = Product::factory()->accessory()->create(['current_price' => 350]);
        $rider = User::factory()->rider()->create(['is_on_duty' => true]);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.create'))
            ->assertOk()
            ->assertSee('Take Phone-In Order');

        $response = $this->actingAs($this->admin)->post(route('admin.orders.store'), [
            'customer' => [
                'phone' => '+880 1811-223344',
                'name' => 'Karim Chowdhury',
                'address' => 'House 14, Road 6, Dhanmondi',
                'area' => 'Dhanmondi',
                'landmark' => 'Near Unimart',
            ],
            'items' => [
                ['product_id' => $refill->id, 'quantity' => 2],
                ['product_id' => $pipe->id, 'quantity' => 1],
            ],
            'delivery_fee' => 50,
            'discount' => 100,
            'notes' => 'Call on arrival',
            'rider_id' => $rider->id,
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame(OrderStatus::Assigned, $order->status);
        $this->assertSame($rider->id, $order->rider_id);
        $this->assertEquals(3250.0, (float) $order->subtotal);
        $this->assertEquals(3200.0, (float) $order->total); // 3250 + 50 - 100
        $this->assertSame(2, $order->empty_cylinders_expected);
        $this->assertDatabaseHas('customers', ['phone' => '01811223344', 'name' => 'Karim Chowdhury']);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('Karim Chowdhury');
    }

    public function test_customer_phone_lookup_returns_existing_customer(): void
    {
        Customer::factory()->create([
            'name' => 'Ayesha Siddika',
            'phone' => '01811000099',
            'address' => 'Road 11, Banani',
            'area' => 'Banani',
            'landmark' => 'Opposite Park',
        ]);

        $this->actingAs($this->admin)
            ->getJson(route('admin.customers.lookup', ['phone' => '+880 1811-000099']))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('customer.name', 'Ayesha Siddika')
            ->assertJsonPath('customer.area', 'Banani');

        $this->actingAs($this->admin)
            ->getJson(route('admin.customers.lookup', ['phone' => '01999999999']))
            ->assertOk()
            ->assertJsonPath('found', false);
    }

    public function test_admin_can_filter_orders_assign_rider_and_cancel(): void
    {
        $rider = User::factory()->rider()->create(['name' => 'Rahim']);
        $customer = Customer::factory()->create(['name' => 'Test Buyer', 'phone' => '01755000001']);
        $order = Order::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.index', ['search' => '01755000001', 'status' => 'pending']))
            ->assertOk()
            ->assertSee($order->code);

        $this->actingAs($this->admin)
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.assign', $order), ['rider_id' => $rider->id])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame($rider->id, $order->fresh()->rider_id);
        $this->assertSame(OrderStatus::Assigned, $order->fresh()->status);

        $this->actingAs($this->admin)
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.cancel', $order), ['reason' => 'Customer changed plan'])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame('Customer changed plan', $order->fresh()->cancel_reason);
    }

    public function test_business_rule_exception_renders_flash_error_for_web_requests(): void
    {
        $deliveredOrder = Order::factory()->create(['status' => OrderStatus::Delivered]);

        $this->actingAs($this->admin)
            ->from(route('admin.orders.show', $deliveredOrder))
            ->post(route('admin.orders.cancel', $deliveredOrder), ['reason' => 'Too late'])
            ->assertRedirect(route('admin.orders.show', $deliveredOrder))
            ->assertSessionHas('error', 'A পৌঁছে গেছে (Delivered) order cannot be cancelled.');
    }
}
