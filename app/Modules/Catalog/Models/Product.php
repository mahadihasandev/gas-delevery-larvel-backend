<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Enums\ProductType;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'brand_id', 'type', 'name', 'sku', 'size_kg', 'description', 'image_path',
    'current_price', 'price_updated_at', 'is_active', 'sort_order',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'size_kg' => 'float',
            'current_price' => 'decimal:2',
            'price_updated_at' => 'datetime',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class)->latest('effective_date')->latest('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('type')->orderBy('sort_order')->orderBy('name');
    }

    public function imageUrl(): ?string
    {
        $path = trim((string) ($this->image_path ?? ''));
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'data:')) {
            return route('media.product', ['product' => $this->id, 'v' => $this->updated_at?->timestamp]);
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return url(ltrim($path, '/'));
    }

    /** True when today's price has not been confirmed yet (prices change daily). */
    public function isPriceStale(): bool
    {
        return $this->price_updated_at === null || ! $this->price_updated_at->isToday();
    }

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }
}
