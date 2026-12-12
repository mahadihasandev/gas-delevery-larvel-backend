<?php

namespace Tests\Feature\Admin;

use App\Core\Support\CacheKeys;
use App\Models\User;
use App\Modules\Catalog\Actions\GetActiveProductsAction;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_bulk_price_update_updates_prices_records_history_and_busts_cache(): void
    {
        $refill = Product::factory()->create([
            'name' => '12 kg Refill',
            'current_price' => 1450,
            'price_updated_at' => now()->subDay(),
        ]);
        $pipe = Product::factory()->accessory()->create([
            'name' => 'Gas Hose Pipe',
            'current_price' => 350,
            'price_updated_at' => now()->subDay(),
        ]);

        // Warm cache
        app(GetActiveProductsAction::class)->execute();
        $this->assertTrue(Cache::has(CacheKeys::activeProducts()));

        $this->actingAs($this->admin)
            ->get(route('admin.prices.index'))
            ->assertOk()
            ->assertSee('Not updated today');

        $this->actingAs($this->admin)
            ->from(route('admin.prices.index'))
            ->post(route('admin.prices.update'), [
                'prices' => [
                    $refill->id => 1490,
                    $pipe->id => 350, // unchanged amount, but stale so today's price gets confirmed
                ],
            ])
            ->assertRedirect(route('admin.prices.index'))
            ->assertSessionHas('success');

        $this->assertEquals(1490.0, (float) $refill->fresh()->current_price);
        $this->assertFalse($refill->fresh()->isPriceStale());
        $this->assertFalse($pipe->fresh()->isPriceStale());

        $this->assertDatabaseHas('product_prices', [
            'product_id' => $refill->id,
            'price' => 1490,
            'previous_price' => 1450,
            'set_by' => $this->admin->id,
        ]);

        $this->assertFalse(Cache::has(CacheKeys::activeProducts()));

        $this->actingAs($this->admin)
            ->get(route('admin.prices.history', $refill))
            ->assertOk()
            ->assertSee('1,490');
    }

    public function test_product_and_brand_changes_bust_active_products_cache(): void
    {
        $brand = Brand::factory()->create(['name' => 'Bashundhara']);
        Product::factory()->create(['brand_id' => $brand->id, 'current_price' => 1450]);

        app(GetActiveProductsAction::class)->execute();
        $this->assertTrue(Cache::has(CacheKeys::activeProducts()));

        // Create product busts cache
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'brand_id' => $brand->id,
                'type' => ProductType::Package->value,
                'name' => '12 kg New Cylinder Package',
                'sku' => 'BASH-12KG-PKG',
                'size_kg' => 12,
                'current_price' => 3850,
                'sort_order' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertFalse(Cache::has(CacheKeys::activeProducts()));
        $created = Product::where('sku', 'BASH-12KG-PKG')->firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.products.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.products.edit', $created))->assertOk();

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $created), [
                'brand_id' => $brand->id,
                'type' => ProductType::Package->value,
                'name' => '12 kg Package Updated',
                'sku' => 'BASH-12KG-PKG',
                'size_kg' => 12,
                'current_price' => 3900,
                'sort_order' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertEquals(3900.0, (float) $created->fresh()->current_price);

        // Warm cache, then toggle product
        app(GetActiveProductsAction::class)->execute();
        $this->assertTrue(Cache::has(CacheKeys::activeProducts()));

        $this->actingAs($this->admin)
            ->from(route('admin.products.index'))
            ->patch(route('admin.products.toggle', $created))
            ->assertRedirect(route('admin.products.index'));

        $this->assertFalse($created->fresh()->is_active);
        $this->assertFalse(Cache::has(CacheKeys::activeProducts()));

        // Warm cache, then update brand
        app(GetActiveProductsAction::class)->execute();
        $this->assertTrue(Cache::has(CacheKeys::activeProducts()));

        $this->actingAs($this->admin)->get(route('admin.brands.index'))->assertOk();

        $this->actingAs($this->admin)
            ->from(route('admin.brands.index'))
            ->put(route('admin.brands.update', $brand), ['name' => 'Bashundhara LP'])
            ->assertRedirect(route('admin.brands.index'));

        $this->assertFalse(Cache::has(CacheKeys::activeProducts()));
        $this->assertDatabaseHas('brands', ['id' => $brand->id, 'name' => 'Bashundhara LP']);
    }
}
