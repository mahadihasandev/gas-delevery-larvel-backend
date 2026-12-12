<?php

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tag', 'title', 'subtitle', 'cta_label', 'action_type', 'image_path', 'sort_order', 'is_active'])]
class Banner extends Model
{
    protected $attributes = [
        'action_type' => 'refill',
        'sort_order' => 0,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrl(): string
    {
        if (str_starts_with($this->image_path, 'data:')) {
            return route('media.banner', ['banner' => $this->id, 'v' => $this->updated_at?->timestamp]);
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        return url(ltrim($this->image_path, '/'));
    }
}
