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
use Illuminate\Support\Str;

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

    /**
     * Auto-generates a clean, human-readable, guaranteed-unique SKU from product name + weight (kg).
     * Examples: "Omera Refill" + 12 -> "OMERA-REFILL-12KG", "Gas Regulator" + null -> "GAS-REGULATOR".
     */
    public static function generateUniqueSku(
        string $name,
        ?float $sizeKg = null,
        ?int $ignoreId = null,
        ?string $brandName = null
    ): string {
        $trimmedName = trim($name);
        $trimmedBrand = trim((string) ($brandName ?? ''));

        $source = $trimmedName;
        if ($trimmedBrand !== '' && ! Str::contains(Str::lower($trimmedName), Str::lower($trimmedBrand))) {
            $source = "{$trimmedBrand} {$trimmedName}";
        }

        $baseSlug = strtoupper(Str::slug($source, '-'));
        if ($baseSlug === '') {
            $baseSlug = 'PROD';
        }

        $weightSuffix = '';
        if ($sizeKg !== null && $sizeKg > 0) {
            $weightClean = rtrim(rtrim(number_format($sizeKg, 2, '.', ''), '0'), '.');
            $weightToken = str_replace('.', '-', $weightClean);
            $alreadyHasWeight = (bool) preg_match(
                '/(?:^|-)'.preg_quote($weightToken, '/').'-?KG(?:$|-)/',
                $baseSlug
            );
            if (! $alreadyHasWeight) {
                $weightSuffix = "-{$weightToken}KG";
            }
        }

        $maxBaseLen = max(1, 34 - strlen($weightSuffix));
        $trimmedBase = rtrim(substr($baseSlug, 0, $maxBaseLen), '-');
        if ($trimmedBase === '') {
            $trimmedBase = 'PROD';
        }

        $root = substr($trimmedBase.$weightSuffix, 0, 36);
        $candidate = $root;
        $counter = 2;

        while (
            static::query()
                ->where('sku', $candidate)
                ->when($ignoreId !== null, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $suffix = "-{$counter}";
            $candidate = substr($root, 0, 40 - strlen($suffix)).$suffix;
            $counter++;
        }

        return $candidate;
    }

    public static function nextSortOrder(): int
    {
        return ((int) static::query()->max('sort_order')) + 1;
    }

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }
}
