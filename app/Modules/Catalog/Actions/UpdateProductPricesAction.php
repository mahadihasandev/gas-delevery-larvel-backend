<?php

namespace App\Modules\Catalog\Actions;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Services\FcmNotificationService;
use App\Core\Support\CacheKeys;
use App\Models\User;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductPrice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Sets today's price for one or many products at once.
 * Keeps a full price history, busts the catalog cache, and notifies customers
 * via FCM push whenever any active gas refill cylinder price changes.
 */
class UpdateProductPricesAction
{
    public function __construct(
        private readonly ?FcmNotificationService $fcm = null,
    ) {}

    /**
     * @param  array<int|string, float|int|string>  $prices  product_id => new price
     * @return int number of products updated
     */
    public function execute(array $prices, User $admin): int
    {
        if ($prices === []) {
            return 0;
        }

        /** @var array<int, array{name: string, old_price: float, new_price: float}> $changedRefills */
        $changedRefills = [];

        $updated = DB::transaction(function () use ($prices, $admin, &$changedRefills): int {
            $products = Product::query()
                ->with('brand:id,name')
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

                $previousPrice = round((float) $product->current_price, 2);
                $priceChanged = $previousPrice !== $price;
                $unchanged = ! $priceChanged && ! $product->isPriceStale();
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

                if ($priceChanged && $product->is_active && $product->type === ProductType::Refill) {
                    $brandPrefix = $product->brand?->name ? trim(explode('(', $product->brand->name)[0]).' ' : '';
                    $changedRefills[] = [
                        'name' => trim($brandPrefix.$product->name),
                        'old_price' => $previousPrice,
                        'new_price' => $price,
                    ];
                }

                $count++;
            }

            return $count;
        });

        if ($updated > 0) {
            Cache::forget(CacheKeys::activeProducts());
        }

        if ($changedRefills !== []) {
            $this->notifyCustomersOfRefillPriceUpdate($changedRefills);
        }

        return $updated;
    }

    /**
     * @param  array<int, array{name: string, old_price: float, new_price: float}>  $changedRefills
     */
    private function notifyCustomersOfRefillPriceUpdate(array $changedRefills): void
    {
        $fcm = $this->fcm ?? app(FcmNotificationService::class);
        if (! $fcm->isConfigured()) {
            return;
        }

        $currency = (string) config('gasdelivery.currency_symbol', '৳');
        $totalChanged = count($changedRefills);

        if ($totalChanged === 1) {
            $item = $changedRefills[0];
            $title = 'গ্যাস রিফিলের নতুন দাম (Gas Price Updated)';
            $body = sprintf(
                '%s: %s%s → %s%s। এখনই অ্যাপে অর্ডার করুন!',
                $item['name'],
                $currency,
                number_format($item['old_price'], 0),
                $currency,
                number_format($item['new_price'], 0)
            );
        } else {
            $title = 'আজকের গ্যাস রিফিলের নতুন দাম (Refill Prices Updated)';
            $highlights = array_map(
                static fn (array $item): string => $item['name'].' '.$currency.number_format($item['new_price'], 0),
                array_slice($changedRefills, 0, 2)
            );
            $extra = $totalChanged > 2 ? ' (+'.($totalChanged - 2).' আরও)' : '';
            $body = implode(', ', $highlights).$extra.' — নতুন দামে এখনই অর্ডার করুন!';
        }

        $fcm->sendToCustomers(
            $title,
            $body,
            [
                'type' => 'refill_price_updated',
                'updated_count' => (string) $totalChanged,
            ],
            'gas_delivery_order_updates'
        );
    }
}
