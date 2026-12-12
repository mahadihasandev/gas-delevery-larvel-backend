<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Order\Enums\OrderPaymentStatus;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'code' => 'GD-'.Str::upper(Str::random(10)),
            'customer_id' => Customer::factory(),
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Unpaid,
            'delivery_address' => fake()->streetAddress(),
            'delivery_area' => 'Dhanmondi',
            'subtotal' => 1450,
            'delivery_fee' => 0,
            'discount' => 0,
            'total' => 1450,
            'empty_cylinders_expected' => 1,
        ];
    }

    public function assignedTo(User $rider): static
    {
        return $this->state(fn () => [
            'rider_id' => $rider->id,
            'status' => OrderStatus::Assigned,
            'assigned_at' => now(),
        ]);
    }
}
