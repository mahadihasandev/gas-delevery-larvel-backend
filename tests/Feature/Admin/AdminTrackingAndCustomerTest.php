<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customer\Models\Customer;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTrackingAndCustomerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_live_tracking_json_endpoint_returns_expected_shape(): void
    {
        $freshRider = User::factory()->rider()->create([
            'name' => 'Rahim',
            'is_on_duty' => true,
            'last_lat' => 23.7465,
            'last_lng' => 90.3760,
            'last_location_at' => now()->subMinute(),
        ]);

        $staleRider = User::factory()->rider()->create([
            'name' => 'Babul',
            'is_on_duty' => false,
            'last_lat' => 23.7937,
            'last_lng' => 90.4066,
            'last_location_at' => now()->subHours(2),
        ]);

        $orderWithCoords = Order::factory()->assignedTo($freshRider)->create([
            'status' => OrderStatus::OutForDelivery,
            'delivery_lat' => 23.7501,
            'delivery_lng' => 90.3782,
            'delivery_area' => 'Dhanmondi',
        ]);

        // Active order without coordinates should not show up in order pins
        Order::factory()->create([
            'delivery_lat' => null,
            'delivery_lng' => null,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.tracking.index'))
            ->assertOk()
            ->assertSee('Live Rider Tracking');

        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.tracking.data'))
            ->assertOk()
            ->assertJsonStructure([
                'updated_at',
                'stale_after_minutes',
                'riders' => [
                    '*' => [
                        'id', 'name', 'phone', 'is_on_duty', 'is_fresh',
                        'lat', 'lng', 'last_location_at', 'last_seen_human',
                        'active_orders_count', 'current_order', 'url',
                    ],
                ],
                'orders' => [
                    '*' => [
                        'code', 'status', 'status_label', 'status_color',
                        'customer_name', 'customer_phone', 'address', 'area',
                        'lat', 'lng', 'total_formatted', 'rider_name', 'url',
                    ],
                ],
            ]);

        $riders = collect($response->json('riders'))->keyBy('id');
        $this->assertTrue($riders[$freshRider->id]['is_fresh']);
        $this->assertSame($orderWithCoords->code, $riders[$freshRider->id]['current_order']['code']);
        $this->assertFalse($riders[$staleRider->id]['is_fresh']);

        $this->assertCount(1, $response->json('orders'));
        $this->assertSame($orderWithCoords->code, $response->json('orders.0.code'));
    }

    public function test_dashboard_overview_shows_stale_price_banner_and_metrics(): void
    {
        Product::factory()->create([
            'name' => '12 kg Refill',
            'price_updated_at' => now()->subDay(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText("Today's gas prices are not confirmed")
            ->assertSee('Operations Overview')
            ->assertSee('Live Rider Map');
    }

    public function test_admin_can_search_view_and_edit_customers(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'Nusrat Jahan',
            'phone' => '01811000003',
            'area' => 'Uttara',
            'address' => 'House 5, Sector 7, Uttara',
        ]);
        Order::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($this->admin)
            ->get(route('admin.customers.index', ['search' => 'Nusrat']))
            ->assertOk()
            ->assertSee('Nusrat Jahan')
            ->assertSee('01811000003');

        $this->actingAs($this->admin)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Order History');

        $this->actingAs($this->admin)
            ->get(route('admin.customers.edit', $customer))
            ->assertOk()
            ->assertSee('Edit Customer');

        $this->actingAs($this->admin)
            ->put(route('admin.customers.update', $customer), [
                'name' => 'Nusrat Jahan Updated',
                'phone' => '01811000003',
                'address' => 'House 12, Sector 11, Uttara',
                'area' => 'Uttara',
                'landmark' => 'Milestone College',
            ])
            ->assertRedirect(route('admin.customers.show', $customer));

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Nusrat Jahan Updated',
            'address' => 'House 12, Sector 11, Uttara',
        ]);
    }
}
