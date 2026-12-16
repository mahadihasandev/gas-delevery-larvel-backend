<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customer\Models\Customer;
use App\Modules\Order\Enums\OrderPaymentStatus;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminMobileApiTest extends TestCase
{
    use RefreshDatabase;

    private function createStaff(UserRole $role, ?array $permissions = null): User
    {
        return User::factory()->create([
            'name' => $role === UserRole::Admin ? 'Super Admin' : 'Operations Manager',
            'email' => $role->value.'@gasdelivery.test',
            'password' => Hash::make('Secret@123'),
            'role' => $role,
            'permissions' => $permissions,
            'is_active' => true,
        ]);
    }

    public function test_admin_and_manager_can_login_via_unified_api(): void
    {
        $admin = $this->createStaff(UserRole::Admin);
        $manager = $this->createStaff(UserRole::Manager);

        $adminRes = $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'Secret@123',
            'device_name' => 'Android Pixel',
        ])->assertOk();

        $adminRes->assertJsonPath('success', true)
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.admin.email', $admin->email)
            ->assertJsonPath('data.rider', null)
            ->assertJsonPath('data.customer', null);

        $this->assertContains('prices.manage', $adminRes->json('data.admin.permissions'));
        $this->assertContains('employees.manage', $adminRes->json('data.admin.permissions'));

        $managerRes = $this->postJson('/api/v1/auth/login', [
            'email' => $manager->email,
            'password' => 'Secret@123',
            'device_name' => 'Android Galaxy',
        ])->assertOk();

        $managerRes->assertJsonPath('data.role', 'manager')
            ->assertJsonPath('data.admin.role', 'manager');

        $this->assertContains('dashboard.view', $managerRes->json('data.admin.permissions'));
        $this->assertNotContains('prices.manage', $managerRes->json('data.admin.permissions'));
    }

    public function test_role_and_permission_boundaries_are_enforced_on_admin_mobile_api(): void
    {
        $manager = $this->createStaff(UserRole::Manager);
        $rider = User::factory()->create(['role' => UserRole::Rider, 'is_active' => true]);

        // Rider cannot access /api/v1/admin/*
        $this->actingAs($rider, 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertForbidden();

        // Manager has dashboard.view and orders.view by default
        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk();

        // Manager does NOT have prices.manage or riders.settle_cash by default
        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/v1/admin/prices')
            ->assertForbidden();

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/v1/admin/riders/{$rider->id}/settle")
            ->assertForbidden();
    }

    public function test_admin_can_operate_full_dashboard_workflow_via_mobile_api(): void
    {
        $admin = $this->createStaff(UserRole::Admin);
        $rider = User::factory()->create([
            'name' => 'Rahim Rider',
            'phone' => '01711000099',
            'role' => UserRole::Rider,
            'is_active' => true,
            'is_on_duty' => true,
            'last_lat' => 23.8103,
            'last_lng' => 90.4125,
            'last_location_at' => now(),
        ]);

        $customer = Customer::create([
            'name' => 'Karim Mia',
            'phone' => '01812345678',
            'address' => 'House 12, Road 5, Ashulia',
            'area' => 'Ashulia',
            'lat' => 23.8901,
            'lng' => 90.3202,
        ]);

        $brand = Brand::create(['name' => 'Bashundhara', 'slug' => 'bashundhara', 'is_active' => true]);
        $product = Product::create([
            'brand_id' => $brand->id,
            'name' => '12kg Refill',
            'sku' => 'BASH-12-REFILL',
            'type' => ProductType::Refill,
            'size_kg' => 12,
            'current_price' => 1450,
            'is_active' => true,
        ]);

        $order = Order::create([
            'code' => 'GD-2026-0001',
            'customer_id' => $customer->id,
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Unpaid,
            'delivery_address' => 'House 12, Road 5, Ashulia',
            'delivery_area' => 'Ashulia',
            'delivery_lat' => 23.8901,
            'delivery_lng' => 90.3202,
            'subtotal' => 1450,
            'delivery_fee' => 0,
            'discount' => 0,
            'total' => 1450,
            'amount_paid' => 0,
        ]);

        $orderToCancel = Order::create([
            'code' => 'GD-2026-0002',
            'customer_id' => $customer->id,
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Unpaid,
            'delivery_address' => 'Savar',
            'delivery_area' => 'Savar',
            'subtotal' => 1450,
            'delivery_fee' => 0,
            'discount' => 0,
            'total' => 1450,
            'amount_paid' => 0,
        ]);

        $cashPayment = Payment::create([
            'order_id' => $order->id,
            'method' => PaymentMethod::Cash,
            'status' => PaymentStatus::Collected,
            'amount' => 1450,
            'collected_by' => $rider->id,
            'collected_at' => now(),
        ]);

        $bkashPayment = Payment::create([
            'order_id' => $orderToCancel->id,
            'method' => PaymentMethod::Bkash,
            'status' => PaymentStatus::PendingVerification,
            'amount' => 1450,
            'bkash_trx_id' => 'TRX99887766',
            'bkash_sender' => '01812345678',
            'collected_by' => $rider->id,
            'collected_at' => now(),
        ]);

        // 1. Overview KPIs
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_orders_today', 2)
            ->assertJsonPath('data.riders_on_duty', 1)
            ->assertJsonPath('data.pending_bkash_count', 1)
            ->assertJsonPath('data.total_cash_held_by_riders', 1450);

        // 2. Orders list & assign rider
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/orders?status=pending')
            ->assertOk()
            ->assertJsonCount(2, 'data.orders')
            ->assertJsonCount(1, 'data.active_riders');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/orders/{$order->code}/assign", ['rider_id' => $rider->id])
            ->assertOk()
            ->assertJsonPath('data.status', 'assigned')
            ->assertJsonPath('data.rider.id', $rider->id);

        // 3. Cancel order
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/orders/{$orderToCancel->code}/cancel", ['reason' => 'Customer requested cancellation'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        // 4. Riders list & settle cash
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/riders')
            ->assertOk()
            ->assertJsonPath('data.0.cash_in_hand', 1450);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/riders/{$rider->id}/settle", ['notes' => 'Handed over in office'])
            ->assertOk()
            ->assertJsonPath('data.amount', 1450);

        $this->assertNotNull($cashPayment->fresh()->cash_settlement_id);

        // 5. Payments list & verify bKash
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/payments?status=pending_verification')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/payments/{$bkashPayment->id}/verify")
            ->assertOk()
            ->assertJsonPath('data.status', 'verified');

        // 6. Prices list & update
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/prices')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/prices', [
                'items' => [
                    ['product_id' => $product->id, 'price' => 1490],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.updated_count', 1);

        $this->assertEquals(1490.0, (float) $product->fresh()->current_price);

        // 7. Products CRUD (list, create, update price/fields, toggle)
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/products')
            ->assertOk()
            ->assertJsonCount(1, 'data.products')
            ->assertJsonCount(1, 'data.brands');

        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'brand_id' => $brand->id,
                'type' => 'refill',
                'name' => '35kg Commercial Refill',
                'size_kg' => 35,
                'current_price' => 3950,
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', '35kg Commercial Refill');

        $newProductId = $created->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/admin/products/{$newProductId}", [
                'brand_id' => $brand->id,
                'type' => 'refill',
                'name' => '35kg Commercial Refill Pro',
                'size_kg' => 35,
                'current_price' => 4100,
            ])
            ->assertOk()
            ->assertJsonPath('data.current_price', 4100);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$newProductId}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // 7b. Web Prices page must render EXACTLY ONE input per product (never duplicate mobile/desktop inputs)
        $pricesHtml = $this->actingAs($admin)
            ->get('/admin/prices')
            ->assertOk()
            ->getContent();
        $this->assertSame(1, substr_count($pricesHtml, 'name="prices['.$product->id.']"'));

        // 8. Live tracking & customers directory
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/tracking')
            ->assertOk()
            ->assertJsonCount(1, 'data.riders')
            ->assertJsonCount(1, 'data.orders');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/customers?search=Karim')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Karim Mia');

        // 8. Me, Own Profile update, Staff Accounts CRUD & Logout
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/me')
            ->assertOk()
            ->assertJsonPath('data.role', 'admin');

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/admin/profile', [
                'name' => 'Owner Updated',
                'phone' => '01700000099',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Owner Updated');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/accounts')
            ->assertOk()
            ->assertJsonStructure(['data' => ['accounts', 'defaults_by_role', 'allowed_by_role']]);

        $newStaff = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/accounts', [
                'name' => 'New Rider',
                'email' => 'newrider@gas.com',
                'phone' => '01799998888',
                'role' => 'rider',
                'password' => '123456',
            ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'rider');

        $staffId = $newStaff->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/admin/accounts/{$staffId}", [
                'name' => 'New Rider Pro',
                'email' => 'newrider@gas.com',
                'phone' => '01799998888',
                'role' => 'manager',
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.role', 'manager');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/accounts/{$staffId}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/admin/accounts/{$staffId}")
            ->assertOk();

        // Admin cannot deactivate self
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/accounts/{$admin->id}/toggle")
            ->assertUnprocessable();

        // 9. Brands, Categories, Banners, Phone Order creation & Customer edit
        $newBrand = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/brands', ['name' => 'Petromax'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Petromax');

        $brandId = $newBrand->json('data.id');
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/brands')->assertOk();
        $this->actingAs($admin, 'sanctum')->putJson("/api/v1/admin/brands/{$brandId}", ['name' => 'Petromax LPG'])->assertOk();
        $this->actingAs($admin, 'sanctum')->patchJson("/api/v1/admin/brands/{$brandId}/toggle")->assertOk();
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/v1/admin/brands/{$brandId}")->assertOk();

        $newCat = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/categories', [
                'name' => 'Commercial Cylinders',
                'filter_type' => 'refill',
            ])
            ->assertCreated();
        $catId = $newCat->json('data.id');
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/categories')->assertOk();
        $this->actingAs($admin, 'sanctum')->patchJson("/api/v1/admin/categories/{$catId}/toggle")->assertOk();
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/v1/admin/categories/{$catId}")->assertOk();

        $newBanner = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/banners', [
                'title' => 'Winter Offer',
                'action_type' => 'refill',
                'image_url' => 'https://example.com/banner.jpg',
            ])
            ->assertCreated();
        $bannerId = $newBanner->json('data.id');
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/banners')->assertOk();
        $this->actingAs($admin, 'sanctum')->patchJson("/api/v1/admin/banners/{$bannerId}/toggle")->assertOk();
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/v1/admin/banners/{$bannerId}")->assertOk();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/customers/lookup?phone=01812345678')
            ->assertOk()
            ->assertJsonPath('data.name', 'Karim Mia');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/orders', [
                'customer_name' => 'Phone Buyer',
                'customer_phone' => '01911223344',
                'delivery_address' => 'Savar Bazar',
                'delivery_area' => 'Savar',
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/admin/customers/{$customer->id}", [
                'name' => 'Karim Updated',
                'phone' => '01812345678',
                'address' => 'New Ashulia Road',
                'area' => 'Ashulia',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Karim Updated');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/auth/logout')
            ->assertOk();
    }

    public function test_product_sku_auto_generates_from_name_and_weight_and_fixes_catalog_edge_cases(): void
    {
        $admin = $this->createStaff(UserRole::Admin);
        $brand = Brand::create(['name' => 'Omera', 'slug' => 'omera', 'is_active' => true]);

        // 1. Mobile API: auto-generates clean SKU from brand + name + weight without manual SKU input
        $first = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'brand_id' => $brand->id,
                'type' => 'refill',
                'name' => 'Refill Cylinder',
                'size_kg' => 12,
                'current_price' => 1450,
            ])
            ->assertCreated()
            ->assertJsonPath('data.sku', 'OMERA-REFILL-CYLINDER-12KG');

        // Duplicate name + weight auto-deduplicates cleanly instead of failing
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'brand_id' => $brand->id,
                'type' => 'refill',
                'name' => 'Refill Cylinder',
                'size_kg' => 12,
                'current_price' => 1460,
            ])
            ->assertCreated()
            ->assertJsonPath('data.sku', 'OMERA-REFILL-CYLINDER-12KG-2');

        // Updating weight regenerates SKU cleanly
        $firstId = $first->json('data.id');
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/admin/products/{$firstId}", [
                'brand_id' => $brand->id,
                'type' => 'refill',
                'name' => 'Refill Cylinder',
                'size_kg' => 35,
                'current_price' => 3950,
            ])
            ->assertOk()
            ->assertJsonPath('data.sku', 'OMERA-REFILL-CYLINDER-35KG');

        // Accessories automatically drop stray size_kg
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'type' => 'accessory',
                'name' => 'High Pressure Regulator',
                'size_kg' => 12,
                'current_price' => 450,
            ])
            ->assertCreated()
            ->assertJsonPath('data.size_kg', null)
            ->assertJsonPath('data.sku', 'HIGH-PRESSURE-REGULATOR');

        // 2. Web Dashboard: create product WITHOUT sku input succeeds and auto-generates SKU
        $this->actingAs($admin)
            ->post('/admin/products', [
                'brand_id' => $brand->id,
                'type' => 'package',
                'name' => 'New Package',
                'size_kg' => 12,
                'current_price' => 2800,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.products.index'));

        $webProduct = Product::query()->where('name', 'New Package')->firstOrFail();
        $this->assertSame('OMERA-NEW-PACKAGE-12KG', $webProduct->sku);

        // 3. Web Dashboard: Bangla brand name generates unique slug without validation error
        $this->actingAs($admin)
            ->post('/admin/brands', [
                'name' => 'বসুন্ধরা গ্যাস',
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Brand::query()->where('name', 'বসুন্ধরা গ্যাস')->exists());
    }

    public function test_sales_accounts_endpoint_aggregates_today_this_month_and_all_time_excluding_cancelled(): void
    {
        $admin = $this->createStaff(UserRole::Admin);
        $customer = Customer::create([
            'name' => 'Salim Ahmed',
            'phone' => '01755551111',
            'address' => 'Ashulia',
            'area' => 'Ashulia',
        ]);
        $brand = Brand::create(['name' => 'Omera', 'slug' => 'omera', 'is_active' => true]);
        $refill = Product::create([
            'brand_id' => $brand->id,
            'name' => '12 kg Refill',
            'sku' => 'OMERA-12KG',
            'type' => ProductType::Refill,
            'size_kg' => 12,
            'current_price' => 1450,
            'is_active' => true,
        ]);

        // 1. Today delivered order (2 cylinders)
        $todayOrder = Order::create([
            'code' => 'GD-SA-001',
            'customer_id' => $customer->id,
            'status' => OrderStatus::Delivered,
            'payment_status' => OrderPaymentStatus::Paid,
            'delivery_address' => 'Ashulia',
            'subtotal' => 2900,
            'delivery_fee' => 50,
            'discount' => 0,
            'total' => 2950,
            'amount_paid' => 2950,
            'delivered_at' => now(),
        ]);
        $todayOrder->items()->create([
            'product_id' => $refill->id,
            'product_name' => 'Omera 12 kg Refill',
            'product_type' => ProductType::Refill,
            'unit_price' => 1450,
            'quantity' => 2,
            'line_total' => 2900,
        ]);

        // 2. Cancelled order today (must NOT be counted)
        $cancelledOrder = Order::create([
            'code' => 'GD-SA-002',
            'customer_id' => $customer->id,
            'status' => OrderStatus::Cancelled,
            'payment_status' => OrderPaymentStatus::Unpaid,
            'delivery_address' => 'Ashulia',
            'subtotal' => 1450,
            'delivery_fee' => 0,
            'discount' => 0,
            'total' => 1450,
            'amount_paid' => 0,
        ]);
        $cancelledOrder->items()->create([
            'product_id' => $refill->id,
            'product_name' => 'Omera 12 kg Refill',
            'product_type' => ProductType::Refill,
            'unit_price' => 1450,
            'quantity' => 1,
            'line_total' => 1450,
        ]);

        // 3. Older order from 2 months ago (only in all_time)
        $oldOrder = Order::create([
            'code' => 'GD-SA-003',
            'customer_id' => $customer->id,
            'status' => OrderStatus::Delivered,
            'payment_status' => OrderPaymentStatus::Paid,
            'delivery_address' => 'Ashulia',
            'subtotal' => 1400,
            'delivery_fee' => 0,
            'discount' => 0,
            'total' => 1400,
            'amount_paid' => 1400,
            'delivered_at' => now()->subMonths(2),
        ]);
        $oldOrder->forceFill(['created_at' => now()->subMonths(2)])->saveQuietly();
        $oldOrder->items()->create([
            'product_id' => $refill->id,
            'product_name' => 'Omera 12 kg Refill',
            'product_type' => ProductType::Refill,
            'unit_price' => 1400,
            'quantity' => 1,
            'line_total' => 1400,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/sales-accounts')
            ->assertOk()
            ->assertJsonPath('data.today.orders_count', 1)
            ->assertJsonPath('data.today.total_qty', 2)
            ->assertJsonPath('data.today.net_revenue', 2950)
            ->assertJsonPath('data.today.items.0.qty_sold', 2)
            ->assertJsonPath('data.today.items.0.total_sales', 2900)
            ->assertJsonPath('data.this_month.orders_count', 1)
            ->assertJsonPath('data.all_time.orders_count', 2)
            ->assertJsonPath('data.all_time.total_qty', 3)
            ->assertJsonPath('data.all_time.net_revenue', 4350);
    }

    public function test_admin_can_manually_set_rider_map_location(): void
    {
        $admin = $this->createStaff(UserRole::Admin);
        $rider = User::factory()->create([
            'name' => 'Kamal Delivery',
            'role' => UserRole::Rider,
            'is_active' => true,
            'last_lat' => null,
            'last_lng' => null,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/riders/{$rider->id}/location", [
                'lat' => 23.891234,
                'lng' => 90.324567,
            ])
            ->assertOk()
            ->assertJsonPath('data.lat', 23.891234)
            ->assertJsonPath('data.lng', 90.324567)
            ->assertJsonPath('data.is_fresh', true);

        $fresh = $rider->fresh();
        $this->assertEquals(23.891234, (float) $fresh->last_lat);
        $this->assertEquals(90.324567, (float) $fresh->last_lng);
        $this->assertNotNull($fresh->last_location_at);

        // Non-rider accounts are rejected cleanly
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/riders/{$admin->id}/location", [
                'lat' => 23.89,
                'lng' => 90.32,
            ])
            ->assertUnprocessable();
    }

    public function test_admin_can_record_manual_product_sale_and_see_it_in_sales_accounts(): void
    {
        $admin = $this->createStaff(UserRole::Admin);
        $brand = Brand::create(['name' => 'Bashundhara', 'slug' => 'bashundhara', 'is_active' => true]);
        $product = Product::create([
            'brand_id' => $brand->id,
            'name' => '12 kg Refill',
            'sku' => 'BASHUNDHARA-12KG',
            'type' => ProductType::Refill,
            'size_kg' => 12,
            'current_price' => 1450,
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/sales-accounts/manual', [
                'product_id' => $product->id,
                'quantity' => 3,
                'unit_price' => 1420,
                'payment_method' => 'cash',
                'buyer_name' => 'Shop Buyer',
                'notes' => 'Cash counter sale',
            ])
            ->assertCreated()
            ->assertJsonPath('data.quantity', 3)
            ->assertJsonPath('data.total', 4260);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/sales-accounts')
            ->assertOk()
            ->assertJsonPath('data.today.orders_count', 1)
            ->assertJsonPath('data.today.delivered_count', 1)
            ->assertJsonPath('data.today.total_qty', 3)
            ->assertJsonPath('data.today.net_revenue', 4260)
            ->assertJsonPath('data.today.items.0.product_name', 'Bashundhara 12 kg Refill')
            ->assertJsonPath('data.today.items.0.qty_sold', 3)
            ->assertJsonPath('data.today.items.0.total_sales', 4260);
    }
}
