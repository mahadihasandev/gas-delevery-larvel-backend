<?php

namespace App\Modules\Order\Actions;

use App\Core\Exceptions\BusinessRuleException;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;

class CancelOrderAction
{
    public function execute(Order $order, string $reason): Order
    {
        if (! $order->status->canTransitionTo(OrderStatus::Cancelled)) {
            throw BusinessRuleException::because("A {$order->status->label()} order cannot be cancelled.");
        }

        $order->update([
            'status' => OrderStatus::Cancelled,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
        ]);

        return $order;
    }
}
