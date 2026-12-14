<?php

namespace App\Modules\Auth\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Signed-in Admin or Manager profile & effective permissions for the mobile dashboard.
 *
 * @mixin \App\Models\User
 */
class AdminProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar_url' => $this->resource->avatarUrl(),
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'permissions' => $this->effectivePermissions(),
        ];
    }
}
