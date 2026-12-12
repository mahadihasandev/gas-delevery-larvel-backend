<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Category */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'subtitle' => $this->subtitle,
            'image_url' => $this->imageUrl(),
            'is_accordion' => (bool) $this->is_accordion,
            'filter_type' => $this->filter_type,
            'brand_id' => $this->brand_id,
            'search_keyword' => $this->search_keyword,
            'sort_order' => (int) $this->sort_order,
            'children' => self::collection($this->whenLoaded('activeChildren')),
        ];
    }
}
