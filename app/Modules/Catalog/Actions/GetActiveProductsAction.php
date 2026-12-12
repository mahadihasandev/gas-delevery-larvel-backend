<?php

namespace App\Modules\Catalog\Actions;

use App\Core\Support\CacheKeys;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Cached list of sellable products with today's price.
 * Stores plain primitive arrays in cache (compatible with Laravel 13's
 * `serializable_classes => false` security default) and hydrates Eloquent
 * models in memory with brand relations already attached.
 */
class GetActiveProductsAction
{
    /** @return Collection<int, Product> */
    public function execute(): Collection
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = Cache::remember(
            CacheKeys::activeProducts(),
            CacheKeys::TTL_LONG,
            static function (): array {
                return Product::query()
                    ->active()
                    ->with('brand:id,name')
                    ->ordered()
                    ->get()
                    ->map(static fn (Product $product): array => [
                        'attributes' => $product->getAttributes(),
                        'brand' => $product->brand?->getAttributes(),
                    ])
                    ->all();
            }
        );

        $models = array_map(static function (array $row): Product {
            $product = (new Product)->newFromBuilder($row['attributes']);
            $brand = isset($row['brand']) && is_array($row['brand'])
                ? (new Brand)->newFromBuilder($row['brand'])
                : null;
            $product->setRelation('brand', $brand);

            return $product;
        }, $rows);

        return new Collection($models);
    }
}
