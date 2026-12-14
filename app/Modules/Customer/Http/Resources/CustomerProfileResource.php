<?php

namespace App\Modules\Customer\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class CustomerProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $customer = $this->resource->relationLoaded('customerProfile')
            ? $this->resource->customerProfile
            : $this->resource->customerProfile()->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone ?? $customer?->phone,
            'role' => $this->role->value,
            'email_verified' => $this->hasVerifiedEmail(),
            'auth_provider' => $this->isGoogleAuthenticated() ? 'google' : 'email',
            'google_connected' => $this->isGoogleAuthenticated(),
            'google_avatar_url' => $this->resource->avatarUrl(),
            'push_enabled' => $this->hasPushToken(),
            'address' => $customer?->address,
            'area' => $customer?->area,
            'landmark' => $customer?->landmark,
            'lat' => $customer?->lat,
            'lng' => $customer?->lng,
        ];
    }
}
