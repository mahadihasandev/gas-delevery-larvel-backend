<?php

namespace App\Modules\Catalog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Modules\Catalog\Models\Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'name' => $this->name,
            'brand_id' => $this->brand_id,
            'brand' => $this->whenLoaded('brand', fn () => $this->brand?->name),
            'size_kg' => $this->size_kg,
            'description' => $this->description,
            'image_url' => $this->imageUrl(),
            'price' => (float) $this->current_price,
            'price_updated_at' => $this->price_updated_at?->toIso8601String(),
        ];
    }
}
