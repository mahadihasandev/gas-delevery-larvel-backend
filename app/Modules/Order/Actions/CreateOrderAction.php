<?php

namespace App\Modules\Order\Actions;

use App\Core\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customer\Actions\UpsertCustomerAction;
use App\Modules\Order\Enums\OrderPaymentStatus;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Creates a phone-in order: upserts the customer, locks each item at today's price,
 * computes totals and (optionally) assigns a rider straight away.
 */
class CreateOrderAction
{
    public function __construct(
        private readonly UpsertCustomerAction $upsertCustomer,
        private readonly AssignRiderAction $assignRider,
    ) {}

    /**
     * @param  array{
     *     customer: array<string, mixed>,
     *     items: list<array{product_id: int, quantity: int}>,
     *     delivery_fee?: float|null,
     *     discount?: float|null,
     *     notes?: string|null,
     *     rider_id?: int|null
     * }  $data
     */
    public function execute(array $data, User $admin): Order
    {
        return DB::transaction(function () use ($data, $admin): Order {
            $customer = $this->upsertCustomer->execute($data['customer']);

            $quantities = [];
            foreach ($data['items'] as $item) {
                $productId = (int) $item['product_id'];
                $quantities[$productId] = ($quantities[$productId] ?? 0) + (int) $item['quantity'];
            }

            $products = Product::query()
                ->active()
                ->with('brand:id,name')
                ->whereIn('id', array_keys($quantities))
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($quantities)) {
                throw BusinessRuleException::because('One or more selected products are not available.');
            }

            $lines = [];
            $subtotal = 0.0;
            $emptyCylinders = 0;

            foreach ($quantities as $productId => $quantity) {
                /** @var Product $product */
                $product = $products->get($productId);
                $unitPrice = (float) $product->current_price;

                if ($unitPrice <= 0) {
                    throw BusinessRuleException::because("Set today's price for {$product->name} before taking orders.");
                }

                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;

                if ($product->type === ProductType::Refill) {
                    $emptyCylinders += $quantity;
                }

                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->brand ? "{$product->brand->name} {$product->name}" : $product->name,
                    'product_type' => $product->type,
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ];
            }

            $deliveryFee = round((float) ($data['delivery_fee'] ?? config('gasdelivery.delivery_fee')), 2);
            $discount = round((float) ($data['discount'] ?? 0), 2);
            $total = round($subtotal + $deliveryFee - $discount, 2);

            if ($total < 0) {
                throw BusinessRuleException::because('Discount cannot be larger than the order amount.');
            }

            $order = Order::create([
                'code' => 'TMP-'.bin2hex(random_bytes(8)),
                'customer_id' => $customer->id,
                'created_by' => $admin->id,
                'status' => OrderStatus::Pending,
                'payment_status' => OrderPaymentStatus::Unpaid,
                'delivery_address' => $customer->address,
                'delivery_area' => $customer->area,
                'delivery_landmark' => $customer->landmark,
                'delivery_lat' => $customer->lat,
                'delivery_lng' => $customer->lng,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'discount' => $discount,
                'total' => $total,
                'empty_cylinders_expected' => $emptyCylinders,
                'notes' => $data['notes'] ?? null,
            ]);

            $order->update(['code' => Order::makeCode($order->id)]);
            $order->items()->createMany($lines);

            if (! empty($data['rider_id'])) {
                $rider = User::query()->riders()->active()->findOrFail($data['rider_id']);
                $order = $this->assignRider->execute($order, $rider);
            }

            return $order->load(['customer', 'items', 'rider']);
        });
    }
}
