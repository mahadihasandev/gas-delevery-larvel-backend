<?php

namespace App\Modules\Payment\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Modules\Payment\Models\Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'method' => $this->method->value,
            'amount' => (float) $this->amount,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'bkash_trx_id' => $this->bkash_trx_id,
            'collected_at' => $this->collected_at?->toIso8601String(),
            'rejection_reason' => $this->rejection_reason,
        ];
    }
}
