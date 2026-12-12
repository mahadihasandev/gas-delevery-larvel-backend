<?php

namespace App\Modules\Rider\Actions;

use App\Core\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Rider\Models\CashSettlement;
use Illuminate\Support\Facades\DB;

/**
 * Rider hands his collected cash to the owner. All unsettled cash payments are
 * attached to one settlement record, which resets his cash in hand to zero.
 */
class SettleRiderCashAction
{
    public function execute(User $rider, User $admin, ?string $notes = null): CashSettlement
    {
        return DB::transaction(function () use ($rider, $admin, $notes): CashSettlement {
            $payments = $rider->unsettledCashPayments()->lockForUpdate()->get(['id', 'amount']);

            if ($payments->isEmpty()) {
                throw BusinessRuleException::because("{$rider->name} has no cash to settle.");
            }

            $settlement = CashSettlement::create([
                'rider_id' => $rider->id,
                'settled_by' => $admin->id,
                'amount' => $payments->sum('amount'),
                'payments_count' => $payments->count(),
                'notes' => $notes,
                'settled_at' => now(),
            ]);

            $rider->collectedPayments()
                ->whereIn('id', $payments->pluck('id'))
                ->update(['cash_settlement_id' => $settlement->id]);

            return $settlement;
        });
    }
}
