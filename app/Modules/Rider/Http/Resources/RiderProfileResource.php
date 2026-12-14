<?php

namespace App\Modules\Rider\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class RiderProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'avatar_url' => $this->resource->avatarUrl(),
            'is_on_duty' => $this->is_on_duty,
            'duty_started_at' => $this->duty_started_at?->toIso8601String(),
            'cash_in_hand' => $this->resource->cashInHand(),
        ];
    }
}
