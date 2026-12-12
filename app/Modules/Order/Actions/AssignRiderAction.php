<?php

namespace App\Modules\Order\Actions;

use App\Core\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;

/** Assigns (or re-assigns) an order to an active rider. */
class AssignRiderAction
{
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

        return $order;
    }
}
