<?php

namespace App\Modules\Order\Actions;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Services\FcmNotificationService;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Rider taps "Start delivery": the order is now on the road.
 * Automatically puts the assigned rider on duty if they forgot to toggle duty first,
 * so live GPS location uploads are accepted immediately for customer & admin tracking.
 */
class StartDeliveryAction
{
    public function __construct(
        private readonly ?FcmNotificationService $fcm = null,
    ) {}

    public function execute(Order $order): Order
    {
        $wasAlreadyStarted = false;

        $updated = DB::transaction(function () use ($order, &$wasAlreadyStarted): Order {
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->with('rider')->findOrFail($order->id);

            if ($order->status === OrderStatus::OutForDelivery) {
                $wasAlreadyStarted = true;
                $this->ensureRiderOnDuty($order);

                return $order; // idempotent: safe to retry on flaky mobile networks
            }

            if (! $order->status->canTransitionTo(OrderStatus::OutForDelivery)) {
                throw BusinessRuleException::because("A {$order->status->label()} order cannot be started.");
            }

            $order->update([
                'status' => OrderStatus::OutForDelivery,
                'out_for_delivery_at' => now(),
            ]);

            $this->ensureRiderOnDuty($order);

            return $order;
        });

        if (! $wasAlreadyStarted) {
            $this->notifyCustomer($updated);
        }

        return $updated;
    }

    private function notifyCustomer(Order $order): void
    {
        $fcm = $this->fcm ?? app(FcmNotificationService::class);
        if (! $fcm->isConfigured()) {
            return;
        }

        $order->loadMissing(['customer.user', 'rider']);
        $customerUser = $order->customer?->user;
        if ($customerUser === null) {
            return;
        }

        $riderName = $order->rider?->name ?? 'Delivery Partner';
        $fcm->sendToUser(
            $customerUser,
            "রাইডার পথে আছে ({$order->code})",
            "{$riderName} আপনার গ্যাস সিলিন্ডার নিয়ে রওনা দিয়েছেন। লাইভ ম্যাপে দেখুন।",
            [
                'type' => 'order_out_for_delivery',
                'order_code' => $order->code,
                'status' => OrderStatus::OutForDelivery->value,
            ],
            'gas_delivery_order_updates'
        );
    }

    private function ensureRiderOnDuty(Order $order): void
    {
        $rider = $order->rider;
        if ($rider !== null && ! $rider->is_on_duty) {
            $rider->update([
                'is_on_duty' => true,
                'duty_started_at' => $rider->duty_started_at ?? now(),
            ]);
        }
    }
}
