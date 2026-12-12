<?php

namespace App\Modules\Order\Models;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Order\Enums\OrderPaymentStatus;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Models\Payment;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'code', 'customer_id', 'rider_id', 'created_by', 'status', 'payment_method', 'payment_status',
    'delivery_address', 'delivery_area', 'delivery_landmark', 'delivery_lat', 'delivery_lng',
    'subtotal', 'delivery_fee', 'discount', 'total', 'amount_paid',
    'empty_cylinders_expected', 'empty_cylinders_received',
    'notes', 'rider_notes', 'cancel_reason',
    'assigned_at', 'out_for_delivery_at', 'delivered_at', 'cancelled_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => OrderPaymentStatus::class,
            'delivery_lat' => 'float',
            'delivery_lng' => 'float',
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'empty_cylinders_expected' => 'integer',
            'empty_cylinders_received' => 'integer',
            'assigned_at' => 'datetime',
            'out_for_delivery_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** Route-model binding by human-friendly code (e.g. GD-261211-0042). */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    // ---- Relations -----------------------------------------------------------

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rider_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    // ---- Scopes --------------------------------------------------------------

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', OrderStatus::active());
    }

    public function scopeStatus(Builder $query, OrderStatus|string|null $status): Builder
    {
        if ($status === null || $status === '') {
            return $query;
        }

        return $query->where('status', $status instanceof OrderStatus ? $status->value : $status);
    }

    public function scopeCreatedToday(Builder $query): Builder
    {
        return $query->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()]);
    }

    public function scopeDeliveredToday(Builder $query): Builder
    {
        return $query->whereBetween('delivered_at', [now()->startOfDay(), now()->endOfDay()]);
    }

    // ---- Helpers ---------------------------------------------------------------

    public function amountDue(): float
    {
        return max(0, (float) $this->total - (float) $this->amount_paid);
    }

    public static function makeCode(int $id): string
    {
        return sprintf('GD-%s-%04d', now()->format('ymd'), $id);
    }

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }
}
