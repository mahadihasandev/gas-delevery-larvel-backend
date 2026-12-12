<?php

namespace App\Modules\Rider\Actions;

use App\Models\User;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Models\Payment;

/** Today's numbers for one rider: deliveries, cash, bKash and cash in hand. */
class GetRiderDailySummaryAction
{
    /**
     * @return array{deliveries: int, active_orders: int, cash_collected: float, bkash_collected: float, cash_in_hand: float, empty_cylinders_received: int}
     */
    public function execute(User $rider): array
    {
        $deliveredToday = Order::query()
            ->where('rider_id', $rider->id)
            ->deliveredToday()
            ->selectRaw('COUNT(*) as deliveries, COALESCE(SUM(empty_cylinders_received), 0) as empties')
            ->first();

        $collectedToday = Payment::query()
            ->where('collected_by', $rider->id)
            ->whereBetween('collected_at', [now()->startOfDay(), now()->endOfDay()])
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->pluck('total', 'method');

        return [
            'deliveries' => (int) ($deliveredToday->deliveries ?? 0),
            'active_orders' => $rider->activeOrders()->count(),
            'cash_collected' => (float) ($collectedToday[PaymentMethod::Cash->value] ?? 0),
            'bkash_collected' => (float) ($collectedToday[PaymentMethod::Bkash->value] ?? 0),
            'cash_in_hand' => $rider->cashInHand(),
            'empty_cylinders_received' => (int) ($deliveredToday->empties ?? 0),
        ];
    }
}
