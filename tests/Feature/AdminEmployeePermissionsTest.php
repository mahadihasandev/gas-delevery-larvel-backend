<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Auth\Enums\Permission;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Actions\CreateOrderAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEmployeePermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleOrder(User $creator): \App\Modules\Order\Models\Order
    {
        $brand = Brand::create(['name' => 'Bashundhara', 'slug' => 'bashundhara', 'is_active' => true]);
        $product = Product::create([
            'brand_id' => $brand->id,
            'sku' => 'TEST-REF-12KG',
            'name' => '12kg LPG Refill',
            'type' => 'refill',
            'current_price' => 1450,
            'price_updated_at' => now(),
            'is_active' => true,
        ]);

        return app(CreateOrderAction::class)->execute([
            'customer' => [
                'name' => 'Test Customer',
                'phone' => '01812345678',
                'address' => 'House 10, Road 5, Dhanmondi',
                'area' => 'Dhanmondi',
            ],
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'rider_id' => null,
        ], $creator);
    }

    public function test_admin_can_create_edit_manage_permissions_and_delete_employees(): void
    {
        $admin = User::factory()->admin()->create();

        // 1. Admin can view Employees page & Create form
        $this->actingAs($admin)->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee('Employees');

        $this->actingAs($admin)->get(route('admin.employees.create'))
            ->assertOk()
            ->assertSee('Permission Manager');

        // 2. Admin creates a Manager with custom permissions (adds prices.manage, omits orders.cancel)
        $response = $this->actingAs($admin)->post(route('admin.employees.store'), [
            'name' => 'Dispatch Manager',
            'email' => 'dispatch@gasdelivery.test',
            'phone' => '01722223333',
            'role' => UserRole::Manager->value,
            'password' => 'Manager@123',
            'password_confirmation' => 'Manager@123',
            'is_active' => '1',
            'permissions_submitted' => '1',
            'permissions' => [
                Permission::DashboardView->value,
                Permission::OrdersView->value,
                Permission::OrdersAssign->value,
                Permission::PricesManage->value,
                // Attempt to inject admin-only permission -> must be stripped!
                Permission::EmployeesManage->value,
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $manager = User::where('email', 'dispatch@gasdelivery.test')->firstOrFail();
        $response->assertRedirect(route('admin.employees.edit', $manager));

        $this->assertEquals(UserRole::Manager, $manager->role);
        $this->assertTrue($manager->hasPermission(Permission::OrdersAssign));
        $this->assertTrue($manager->hasPermission(Permission::PricesManage));
        $this->assertFalse($manager->hasPermission(Permission::OrdersCancel));
        $this->assertFalse($manager->hasPermission(Permission::EmployeesManage));

        // 3. Admin edits Manager to revoke orders.assign and grant banners.manage
        $this->actingAs($admin)->put(route('admin.employees.update', $manager), [
            'name' => 'Dispatch Manager Updated',
            'email' => 'dispatch@gasdelivery.test',
            'phone' => '01722223333',
            'role' => UserRole::Manager->value,
            'is_active' => '1',
            'permissions_submitted' => '1',
            'permissions' => [
                Permission::DashboardView->value,
                Permission::OrdersView->value,
                Permission::BannersManage->value,
            ],
        ])->assertRedirect(route('admin.employees.edit', $manager));

        $manager->refresh();
        $this->assertEquals('Dispatch Manager Updated', $manager->name);
        $this->assertFalse($manager->hasPermission(Permission::OrdersAssign));
        $this->assertTrue($manager->hasPermission(Permission::BannersManage));

        // 4. Admin can delete the Manager account
        $this->actingAs($admin)->delete(route('admin.employees.destroy', $manager))
            ->assertRedirect(route('admin.employees.index'));

        $this->assertDatabaseMissing('users', ['id' => $manager->id]);
    }

    public function test_manager_can_view_orders_and_assign_delivery_but_cannot_manage_employees(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create([
            'email' => 'mgr@gasdelivery.test',
            'password' => 'Manager@123',
        ]);
        $rider = User::factory()->rider()->create(['email' => 'rider1@gasdelivery.test']);
        $order = $this->createSampleOrder($admin);

        // Manager can sign in via dashboard login form
        $this->post(route('admin.login.store'), [
            'email' => 'mgr@gasdelivery.test',
            'password' => 'Manager@123',
        ])->assertRedirect(route('admin.dashboard'));

        // Manager can view orders & assign delivery man
        $this->actingAs($manager)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($manager)->get(route('admin.orders.show', $order))->assertOk();
        $this->actingAs($manager)->post(route('admin.orders.assign', $order), [
            'rider_id' => $rider->id,
        ])->assertRedirect();

        $this->assertEquals($rider->id, $order->fresh()->rider_id);

        // Manager CANNOT view, create, edit, or delete employee accounts (403 Forbidden)
        $this->actingAs($manager)->get(route('admin.employees.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.employees.create'))->assertForbidden();
        $this->actingAs($manager)->post(route('admin.employees.store'), [
            'name' => 'Unauthorized',
            'email' => 'bad@gasdelivery.test',
            'role' => 'rider',
            'password' => 'Rider@123',
            'password_confirmation' => 'Rider@123',
        ])->assertForbidden();
        $this->actingAs($manager)->get(route('admin.employees.edit', $rider))->assertForbidden();
        $this->actingAs($manager)->put(route('admin.employees.update', $rider), [
            'name' => 'Hacked',
            'email' => 'rider1@gasdelivery.test',
            'role' => 'rider',
        ])->assertForbidden();
        $this->actingAs($manager)->delete(route('admin.employees.destroy', $rider))->assertForbidden();

        // Manager ALSO cannot create/edit/toggle riders through /admin/riders/*
        $this->actingAs($manager)->get(route('admin.riders.create'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.riders.edit', $rider))->assertForbidden();
        $this->actingAs($manager)->patch(route('admin.riders.toggle', $rider))->assertForbidden();

        // Manager cannot access unpermitted default sections like Daily Prices until Admin grants it
        $this->actingAs($manager)->get(route('admin.prices.index'))->assertForbidden();

        // Sidebar should NOT show Employees & Roles to Manager
        $this->actingAs($manager)->get(route('admin.orders.index'))
            ->assertDontSee('Employees &amp; Roles', false);
    }

    public function test_admin_granting_and_revoking_manager_permissions_enforces_immediately(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $rider = User::factory()->rider()->create();
        $order = $this->createSampleOrder($admin);

        // Initially manager CANNOT manage prices, CAN assign orders
        $this->actingAs($manager)->get(route('admin.prices.index'))->assertForbidden();
        $this->actingAs($manager)->post(route('admin.orders.assign', $order), [
            'rider_id' => $rider->id,
        ])->assertRedirect();

        // Admin grants prices.manage and revokes orders.assign
        $this->actingAs($admin)->put(route('admin.employees.update', $manager), [
            'name' => $manager->name,
            'email' => $manager->email,
            'phone' => $manager->phone,
            'role' => UserRole::Manager->value,
            'is_active' => '1',
            'permissions_submitted' => '1',
            'permissions' => [
                Permission::DashboardView->value,
                Permission::OrdersView->value,
                Permission::PricesManage->value,
            ],
        ])->assertRedirect();

        $manager->refresh();

        // Now manager CAN access prices, and CANNOT assign orders
        $this->actingAs($manager)->get(route('admin.prices.index'))->assertOk();
        $this->actingAs($manager)->post(route('admin.orders.assign', $order), [
            'rider_id' => $rider->id,
        ])->assertForbidden();
    }

    public function test_delivery_man_and_customer_cannot_access_dashboard_or_manipulate_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $rider = User::factory()->rider()->create([
            'email' => 'deliveryman@gasdelivery.test',
            'password' => 'Rider@123',
        ]);
        $customer = User::factory()->customer()->create([
            'email' => 'buyer@gasdelivery.test',
            'password' => 'Customer@123',
        ]);
        $order = $this->createSampleOrder($admin);

        // Delivery man cannot log into dashboard
        $this->post(route('admin.login.store'), [
            'email' => 'deliveryman@gasdelivery.test',
            'password' => 'Rider@123',
        ])->assertSessionHasErrors('email');

        // Customer cannot log into dashboard
        $this->post(route('admin.login.store'), [
            'email' => 'buyer@gasdelivery.test',
            'password' => 'Customer@123',
        ])->assertSessionHasErrors('email');

        // Delivery man & customer receive 403 on dashboard, order assign, and employee routes
        foreach ([$rider, $customer] as $nonDashboardUser) {
            $this->actingAs($nonDashboardUser)->get(route('admin.dashboard'))->assertForbidden();
            $this->actingAs($nonDashboardUser)->get(route('admin.orders.index'))->assertForbidden();
            $this->actingAs($nonDashboardUser)->post(route('admin.orders.assign', $order), [
                'rider_id' => $rider->id,
            ])->assertForbidden();
            $this->actingAs($nonDashboardUser)->get(route('admin.employees.index'))->assertForbidden();
        }
    }

    public function test_admin_revoking_rider_delivery_permission_blocks_mobile_api(): void
    {
        $admin = User::factory()->admin()->create();
        $rider = User::factory()->rider()->create([
            'email' => 'riderperm@gasdelivery.test',
            'permissions' => [], // Admin revoked delivery.accept & delivery.complete
        ]);

        $order = $this->createSampleOrder($admin);
        $order->update(['rider_id' => $rider->id, 'status' => 'assigned', 'assigned_at' => now()]);

        $this->actingAs($rider, 'sanctum')
            ->postJson("/api/v1/rider/orders/{$order->code}/start")
            ->assertForbidden();
    }

    public function test_admin_cannot_delete_or_demote_self(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete(route('admin.employees.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $this->actingAs($admin)->put(route('admin.employees.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'phone' => $admin->phone,
            'role' => UserRole::Manager->value,
            'is_active' => '1',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertEquals(UserRole::Admin, $admin->fresh()->role);
    }
}
