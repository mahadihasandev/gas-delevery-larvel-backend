<?php

namespace App\Modules\Order\Actions;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\Phone;
use App\Models\User;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customer\Models\Customer;
use App\Modules\Order\Enums\OrderPaymentStatus;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Places an order directly from the customer app:
 * - Allows immediate ordering & live tracking without email verification
 * - Locks all unit prices from today's server catalog (never trusts client totals)
 * - Saves/updates the customer's address & GPS for one-tap future checkouts
 * - Supports Cash on Delivery or bKash (optionally with upfront TrxID for verification)
 */
class CreateCustomerOrderAction
{
    /**
     * @param  array{
     *     items: list<array{product_id: int, quantity: int}>,
     *     payment_method: string,
     *     bkash_trx_id?: ?string,
     *     bkash_sender?: ?string,
     *     phone: string,
     *     address: string,
     *     area?: ?string,
     *     landmark?: ?string,
     *     lat?: ?float,
     *     lng?: ?float,
     *     notes?: ?string
     * }  $data
     */
    public function execute(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data): Order {
            $phone = Phone::normalize($data['phone']);
            $customer = $this->syncCustomerProfile($user, $phone, $data);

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
                throw BusinessRuleException::because('One or more items in your cart are no longer available.');
            }

            $lines = [];
            $subtotal = 0.0;
            $emptyCylinders = 0;

            foreach ($quantities as $productId => $quantity) {
                /** @var Product $product */
                $product = $products->get($productId);
                $unitPrice = (float) $product->current_price;

                if ($unitPrice <= 0) {
                    throw BusinessRuleException::because("{$product->name} is temporarily unavailable.");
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

            $deliveryFee = round((float) config('gasdelivery.delivery_fee', 0), 2);
            $total = round($subtotal + $deliveryFee, 2);
            $paymentMethod = PaymentMethod::from($data['payment_method']);
            $hasUpfrontBkash = $paymentMethod === PaymentMethod::Bkash && ! empty($data['bkash_trx_id']);
            [$resolvedLat, $resolvedLng] = $this->resolveCoordinates(
                $data['lat'] ?? $customer->lat,
                $data['lng'] ?? $customer->lng,
                $data['area'] ?? $customer->area,
                $data['address'],
            );

            $order = Order::create([
                'code' => 'TMP-'.bin2hex(random_bytes(8)),
                'customer_id' => $customer->id,
                'created_by' => $user->id,
                'status' => OrderStatus::Pending,
                'payment_method' => $paymentMethod,
                'payment_status' => $hasUpfrontBkash
                    ? OrderPaymentStatus::PendingVerification
                    : OrderPaymentStatus::Unpaid,
                'delivery_address' => $data['address'],
                'delivery_area' => $data['area'] ?? null,
                'delivery_landmark' => $data['landmark'] ?? null,
                'delivery_lat' => $resolvedLat,
                'delivery_lng' => $resolvedLng,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'discount' => 0,
                'total' => $total,
                'empty_cylinders_expected' => $emptyCylinders,
                'notes' => $data['notes'] ?? null,
            ]);

            $order->update(['code' => Order::makeCode($order->id)]);
            $order->items()->createMany($lines);

            if ($hasUpfrontBkash) {
                Payment::create([
                    'order_id' => $order->id,
                    'method' => PaymentMethod::Bkash,
                    'amount' => $total,
                    'status' => PaymentStatus::PendingVerification,
                    'bkash_trx_id' => strtoupper(trim((string) $data['bkash_trx_id'])),
                    'bkash_sender' => Phone::normalize($data['bkash_sender'] ?? $phone),
                    'collected_at' => now(),
                ]);
            }

            return $order->load(['customer', 'rider', 'items', 'latestPayment']);
        });
    }

    private function syncCustomerProfile(User $user, string $phone, array $data): Customer
    {
        if ($user->phone === null) {
            $phoneTaken = User::where('phone', $phone)->where('id', '!=', $user->id)->exists();
            if (! $phoneTaken) {
                $user->update(['phone' => $phone]);
            }
        }

        $existing = $user->customerProfile()->first()
            ?? Customer::where('phone', $phone)->whereNull('user_id')->first();

        $attributes = [
            'user_id' => $user->id,
            'name' => $user->name,
            'phone' => $phone,
            'address' => $data['address'],
            'area' => $data['area'] ?? null,
            'landmark' => $data['landmark'] ?? null,
            'lat' => $data['lat'] ?? ($existing?->lat),
            'lng' => $data['lng'] ?? ($existing?->lng),
        ];

        if ($existing !== null) {
            $existing->update($attributes);

            return $existing;
        }

        return Customer::create($attributes);
    }

    /**
     * Resolves delivery GPS coordinates from client GPS, saved customer profile,
     * or well-known Dhaka neighborhood centroids so the live map always shows a pin.
     *
     * @return array{0: ?float, 1: ?float}
     */
    private function resolveCoordinates(?float $lat, ?float $lng, ?string $area, string $address): array
    {
        if ($lat !== null && $lng !== null) {
            return [$lat, $lng];
        }

        $haystack = strtolower(trim(($area ?? '').' '.$address));
        $dhakaAreas = [
            'dhanmondi' => [23.7461, 90.3742],
            'gulshan' => [23.7925, 90.4078],
            'banani' => [23.7937, 90.4066],
            'uttara' => [23.8759, 90.3795],
            'mirpur' => [23.8041, 90.3667],
            'mohammadpur' => [23.7662, 90.3589],
            'bashundhara' => [23.8151, 90.4255],
            'motijheel' => [23.7330, 90.4172],
            'badda' => [23.7805, 90.4267],
            'rampura' => [23.7612, 90.4208],
            'khilgaon' => [23.7566, 90.4254],
            'tejgaon' => [23.7639, 90.3917],
            'farmgate' => [23.7561, 90.3872],
            'panthapath' => [23.7525, 90.3854],
            'baridhara' => [23.8058, 90.4193],
            'niketan' => [23.7764, 90.4119],
            'lalmatia' => [23.7568, 90.3698],
            'shantinagar' => [23.7385, 90.4143],
            'malibagh' => [23.7484, 90.4126],
            'jatrabari' => [23.7106, 90.4349],
            'wari' => [23.7176, 90.4176],
            'dhaka' => [23.7808, 90.4071],
        ];

        foreach ($dhakaAreas as $name => $coords) {
            if (str_contains($haystack, $name)) {
                return $coords;
            }
        }

        return [23.7808, 90.4071];
    }
}
