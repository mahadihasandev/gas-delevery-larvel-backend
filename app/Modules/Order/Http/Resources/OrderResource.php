<?php

namespace App\Modules\Order\Http\Resources;

use App\Modules\Payment\Http\Resources\PaymentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Order as the rider app sees it. Keys are stable and snake_case; the
 * Android client maps them 1:1 to its DTOs.
 *
 * @mixin \App\Modules\Order\Models\Order
 */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_status' => $this->payment_status->value,
            'payment_status_label' => $this->payment_status->label(),
            'payment_method' => $this->payment_method?->value,

            'customer' => $this->whenLoaded('customer', fn () => [
                'name' => $this->customer->name,
                'phone' => $this->customer->phone,
                'alt_phone' => $this->customer->alt_phone,
            ]),

            'rider' => $this->whenLoaded('rider', fn () => $this->rider ? [
                'id' => $this->rider->id,
                'name' => $this->rider->name,
                'phone' => $this->rider->phone,
                'is_on_duty' => $this->rider->is_on_duty,
            ] : null),

            'delivery' => [
                'address' => $this->delivery_address,
                'area' => $this->delivery_area,
                'landmark' => $this->delivery_landmark,
                'lat' => $this->delivery_lat,
                'lng' => $this->delivery_lng,
            ],

            'items' => OrderItemResource::collection($this->whenLoaded('items')),

            'totals' => [
                'subtotal' => (float) $this->subtotal,
                'delivery_fee' => (float) $this->delivery_fee,
                'discount' => (float) $this->discount,
                'total' => (float) $this->total,
                'amount_paid' => (float) $this->amount_paid,
                'amount_due' => $this->amountDue(),
            ],

            'empty_cylinders_expected' => $this->empty_cylinders_expected,
            'empty_cylinders_received' => $this->empty_cylinders_received,
            'notes' => $this->notes,
            'rider_notes' => $this->rider_notes,

            'payment' => PaymentResource::make($this->whenLoaded('latestPayment')),

            'timeline' => [
                'created_at' => $this->created_at?->toIso8601String(),
                'assigned_at' => $this->assigned_at?->toIso8601String(),
                'out_for_delivery_at' => $this->out_for_delivery_at?->toIso8601String(),
                'delivered_at' => $this->delivered_at?->toIso8601String(),
                'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            ],
        ];
    }
}
