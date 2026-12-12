<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Order\Enums\OrderPaymentStatus;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPaymentAndRiderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_verify_and_reject_bkash_payments(): void
    {
        $rider = User::factory()->rider()->create();
        $orderToVerify = Order::factory()->create([
            'status' => OrderStatus::Delivered,
            'payment_status' => OrderPaymentStatus::PendingVerification,
            'total' => 1450,
        ]);
        $bkashVerify = Payment::create([
            'order_id' => $orderToVerify->id,
            'method' => PaymentMethod::Bkash,
            'amount' => 1450,
            'status' => PaymentStatus::PendingVerification,
            'bkash_trx_id' => 'TRX11112222',
            'bkash_sender' => '01811000001',
            'collected_by' => $rider->id,
            'collected_at' => now(),
        ]);

        $orderToReject = Order::factory()->create([
            'status' => OrderStatus::Delivered,
            'payment_status' => OrderPaymentStatus::PendingVerification,
            'total' => 2900,
        ]);
        $bkashReject = Payment::create([
            'order_id' => $orderToReject->id,
            'method' => PaymentMethod::Bkash,
            'amount' => 2900,
            'status' => PaymentStatus::PendingVerification,
            'bkash_trx_id' => 'TRX99998888',
            'bkash_sender' => '01811000002',
            'collected_by' => $rider->id,
            'collected_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('TRX11112222')
            ->assertSee('TRX99998888');

        $this->actingAs($this->admin)
            ->from(route('admin.payments.index'))
            ->post(route('admin.payments.verify', $bkashVerify))
            ->assertRedirect(route('admin.payments.index'))
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Verified, $bkashVerify->fresh()->status);
        $this->assertSame(OrderPaymentStatus::Paid, $orderToVerify->fresh()->payment_status);
        $this->assertEquals(1450.0, (float) $orderToVerify->fresh()->amount_paid);

        $this->actingAs($this->admin)
            ->from(route('admin.payments.index'))
            ->post(route('admin.payments.reject', $bkashReject), [
                'rejection_reason' => 'TrxID not received in merchant wallet',
            ])
            ->assertRedirect(route('admin.payments.index'))
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Rejected, $bkashReject->fresh()->status);
        $this->assertSame('TrxID not received in merchant wallet', $bkashReject->fresh()->rejection_reason);
        $this->assertSame(OrderPaymentStatus::Rejected, $orderToReject->fresh()->payment_status);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('TRX11112222')
            ->assertSee('TRX99998888');
    }

    public function test_admin_can_settle_rider_cash_and_see_settlement_history(): void
    {
        $rider = User::factory()->rider()->create(['name' => 'Rahim']);

        foreach ([1450, 1800] as $amount) {
            Payment::create([
                'order_id' => Order::factory()->create()->id,
                'method' => PaymentMethod::Cash,
                'amount' => $amount,
                'status' => PaymentStatus::Collected,
                'collected_by' => $rider->id,
                'collected_at' => now(),
            ]);
        }

        $this->assertEquals(3250.0, $rider->cashInHand());

        $this->actingAs($this->admin)
            ->from(route('admin.riders.index'))
            ->post(route('admin.riders.settle', $rider), ['notes' => 'Evening cash handover'])
            ->assertRedirect(route('admin.riders.index'))
            ->assertSessionHas('success');

        $this->assertEquals(0.0, $rider->cashInHand());
        $this->assertDatabaseHas('cash_settlements', [
            'rider_id' => $rider->id,
            'settled_by' => $this->admin->id,
            'amount' => 3250,
            'payments_count' => 2,
            'notes' => 'Evening cash handover',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.riders.index'))
            ->assertOk()
            ->assertSee('Evening cash handover');
    }

    public function test_admin_can_create_rider_and_deactivating_revokes_sanctum_tokens(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.riders.store'), [
                'name' => 'Jamal Rider',
                'phone' => '+880 1710-000099',
                'password' => 'Rider@1234',
                'password_confirmation' => 'Rider@1234',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $rider = User::query()->where('phone', '01710000099')->firstOrFail();
        $rider->update(['is_on_duty' => true]);
        $token = $rider->createToken('Redmi Note', ['rider'])->plainTextToken;

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->actingAs($this->admin)
            ->from(route('admin.riders.show', $rider))
            ->patch(route('admin.riders.toggle', $rider))
            ->assertRedirect(route('admin.riders.show', $rider))
            ->assertSessionHas('success');

        $rider->refresh();
        $this->assertFalse($rider->is_active);
        $this->assertFalse($rider->is_on_duty);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Revoked token cannot access rider API (clear in-memory admin guard first so Sanctum checks Bearer token)
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/rider/me')->assertUnauthorized();
    }

    public function test_admin_can_view_rider_create_edit_and_reset_password(): void
    {
        $rider = User::factory()->rider()->create(['name' => 'Old Name', 'phone' => '01710000055']);

        $this->actingAs($this->admin)->get(route('admin.riders.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.riders.edit', $rider))->assertOk();

        $this->actingAs($this->admin)
            ->put(route('admin.riders.update', $rider), [
                'name' => 'Updated Rider',
                'phone' => '01710000055',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.riders.show', $rider));

        $this->assertDatabaseHas('users', ['id' => $rider->id, 'name' => 'Updated Rider']);

        $this->actingAs($this->admin)
            ->from(route('admin.riders.show', $rider))
            ->patch(route('admin.riders.password', $rider), [
                'password' => 'NewPass@123',
                'password_confirmation' => 'NewPass@123',
            ])
            ->assertRedirect(route('admin.riders.show', $rider))
            ->assertSessionHas('success');
    }
}
