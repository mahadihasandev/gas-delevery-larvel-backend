<?php

namespace App\Modules\Payment\Models;

use App\Models\User;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Rider\Models\CashSettlement;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id', 'method', 'amount', 'status', 'bkash_trx_id', 'bkash_sender',
    'collected_by', 'collected_at', 'verified_by', 'verified_at', 'rejection_reason', 'cash_settlement_id',
])]
class Payment extends Model
{
    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'collected_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(CashSettlement::class, 'cash_settlement_id');
    }

    public function scopePendingBkash(Builder $query): Builder
    {
        return $query->where('method', PaymentMethod::Bkash->value)
            ->where('status', PaymentStatus::PendingVerification->value);
    }
}
