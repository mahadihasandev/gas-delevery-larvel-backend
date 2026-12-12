<?php

namespace App\Modules\Order\Actions;

use App\Core\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Rider rejects an assigned order before starting delivery:
 * returns the order to Pending (unassigned) so admin/manager can dispatch it to another rider,
 * and appends a clear rejection note for visibility in the dashboard.
 */
class RejectAssignmentAction
{
    public function execute(Order $order, User $rider, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $rider, $reason): Order {
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::Assigned) {
                throw BusinessRuleException::because(
                    "Only an assigned order that hasn't started can be rejected (currently {$order->status->label()})."
                );
            }

            if ((int) $order->rider_id !== (int) $rider->id) {
                throw BusinessRuleException::because('This order is no longer assigned to you.');
            }

            $cleanReason = trim((string) $reason);
            $entry = $cleanReason !== ''
                ? "Rejected by {$rider->name}: {$cleanReason}"
                : "Rejected by {$rider->name}";

            $existingNotes = trim((string) $order->rider_notes);
            $updatedNotes = $existingNotes !== '' ? "{$existingNotes}\n{$entry}" : $entry;

            $order->update([
                'status' => OrderStatus::Pending,
                'rider_id' => null,
                'assigned_at' => null,
                'rider_notes' => $updatedNotes,
            ]);

            return $order->fresh(['customer', 'items', 'latestPayment']);
        });
    }
}
