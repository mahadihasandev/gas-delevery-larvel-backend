<?php

namespace Database\Factories;

use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'type' => ProductType::Refill,
            'name' => '12 kg Refill',
            'sku' => 'SKU-'.Str::upper(Str::random(8)),
            'size_kg' => 12,
            'current_price' => 1450,
            'price_updated_at' => now(),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function package(): static
    {
        return $this->state(fn () => [
            'type' => ProductType::Package,
            'name' => '12 kg New Cylinder Package',
            'current_price' => 3800,
        ]);
    }

    public function accessory(): static
    {
        return $this->state(fn () => [
            'brand_id' => null,
            'type' => ProductType::Accessory,
            'name' => 'Gas Hose Pipe',
            'size_kg' => null,
            'current_price' => 350,
        ]);
    }
}
