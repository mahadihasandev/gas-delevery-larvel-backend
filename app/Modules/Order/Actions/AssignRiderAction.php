<?php

namespace App\Modules\Order\Actions;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Services\FcmNotificationService;
use App\Models\User;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;

/** Assigns (or re-assigns) an order to an active rider. */
class AssignRiderAction
{
    public function __construct(
        private readonly ?FcmNotificationService $fcm = null,
    ) {}

    public function execute(Order $order, User $rider): Order
    {
        if (! $rider->isRider() || ! $rider->is_active) {
            throw BusinessRuleException::because('Orders can only be assigned to an active rider.');
        }

        if (! $order->status->canTransitionTo(OrderStatus::Assigned)) {
            throw BusinessRuleException::because("A {$order->status->label()} order cannot be re-assigned.");
        }

        $order->update([
            'rider_id' => $rider->id,
            'status' => OrderStatus::Assigned,
            'assigned_at' => now(),
        ]);

        $this->dispatchNotifications($order, $rider);

        return $order;
    }

    private function dispatchNotifications(Order $order, User $rider): void
    {
        $fcm = $this->fcm ?? app(FcmNotificationService::class);
        if (! $fcm->isConfigured()) {
            return;
        }

        $order->loadMissing('customer.user');
        $area = $order->delivery_area ?: $order->delivery_address;

        $fcm->sendToUser(
            $rider,
            "নতুন অর্ডার ({$order->code})",
            ($order->customer?->name ?? 'Customer')." · {$area} · ৳".number_format((float) $order->total, 0),
            [
                'type' => 'rider_order_assigned',
                'order_code' => $order->code,
                'status' => OrderStatus::Assigned->value,
            ],
            'gas_delivery_incoming_orders'
        );

        $customerUser = $order->customer?->user;
        if ($customerUser !== null) {
            $fcm->sendToUser(
                $customerUser,
                "ডেলিভারি ম্যান নির্ধারিত ({$order->code})",
                "{$rider->name} আপনার গ্যাস সিলিন্ডার অর্ডারের জন্য নির্ধারিত হয়েছেন।",
                [
                    'type' => 'order_assigned',
                    'order_code' => $order->code,
                    'status' => OrderStatus::Assigned->value,
                ],
                'gas_delivery_order_updates'
            );
        }
    }
}
