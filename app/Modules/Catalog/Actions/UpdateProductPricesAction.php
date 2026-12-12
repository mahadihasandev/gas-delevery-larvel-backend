<?php

namespace App\Modules\Catalog\Actions;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\CacheKeys;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductPrice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Sets today's price for one or many products at once.
 * Keeps a full price history and only writes rows for prices that actually changed
 * (or have not been confirmed today).
 */
class UpdateProductPricesAction
{
    /**
     * @param  array<int|string, float|int|string>  $prices  product_id => new price
     * @return int number of products updated
     */
    public function execute(array $prices, User $admin): int
    {
        if ($prices === []) {
            return 0;
        }

        $updated = DB::transaction(function () use ($prices, $admin): int {
            $products = Product::query()
                ->whereIn('id', array_keys($prices))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $today = now()->toDateString();
            $count = 0;

            foreach ($prices as $productId => $rawPrice) {
                $product = $products->get((int) $productId);
                $price = round((float) $rawPrice, 2);

                if ($product === null) {
                    continue;
                }

                if ($price <= 0) {
                    throw BusinessRuleException::because("Price for {$product->name} must be greater than zero.");
                }

                $unchanged = (float) $product->current_price === $price && ! $product->isPriceStale();
                if ($unchanged) {
                    continue;
                }

                ProductPrice::create([
                    'product_id' => $product->id,
                    'price' => $price,
                    'previous_price' => $product->current_price,
                    'effective_date' => $today,
                    'set_by' => $admin->id,
                ]);

                $product->update([
                    'current_price' => $price,
                    'price_updated_at' => now(),
                ]);

                $count++;
            }

            return $count;
        });

        if ($updated > 0) {
            Cache::forget(CacheKeys::activeProducts());
        }

        return $updated;
    }
}
