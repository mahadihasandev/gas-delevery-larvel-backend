<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Core\Support\CacheKeys;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\UpdateProductPricesAction;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Http\Requests\Admin\StoreProductRequest;
use App\Modules\Catalog\Http\Requests\Admin\UpdateProductRequest;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductPrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $type = $request->query('type');
        $status = $request->query('status');
        $brandId = $request->query('brand_id');

        $query = Product::query()->with('brand:id,name');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if (filled($type) && ProductType::tryFrom((string) $type) !== null) {
            $query->where('type', (string) $type);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if (filled($brandId)) {
            $query->where('brand_id', (int) $brandId);
        }

        $products = $query->ordered()->paginate(15)->withQueryString();
        $brands = Brand::query()->orderBy('name')->get(['id', 'name', 'is_active']);

        return view('admin.products.index', [
            'products' => $products,
            'brands' => $brands,
            'types' => ProductType::cases(),
            'filters' => [
                'search' => $search,
                'type' => $type,
                'status' => $status,
                'brand_id' => $brandId,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name', 'is_active']),
            'types' => ProductType::cases(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $product = DB::transaction(function () use ($data, $request): Product {
            $product = Product::create([
                'brand_id' => $data['brand_id'] ?? null,
                'type' => $data['type'],
                'name' => $data['name'],
                'sku' => $data['sku'],
                'size_kg' => $data['size_kg'] ?? null,
                'description' => $data['description'] ?? null,
                'current_price' => round((float) $data['current_price'], 2),
                'price_updated_at' => now(),
                'sort_order' => $data['sort_order'] ?? 0,
                'is_active' => $request->boolean('is_active', true),
            ]);

            ProductPrice::create([
                'product_id' => $product->id,
                'price' => $product->current_price,
                'previous_price' => null,
                'effective_date' => now()->toDateString(),
                'set_by' => $request->user()->id,
            ]);

            return $product;
        });

        Cache::forget(CacheKeys::activeProducts());

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Product {$product->name} created.");
    }

    public function edit(Product $product): View
    {
        $product->load('brand:id,name');

        return view('admin.products.edit', [
            'product' => $product,
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name', 'is_active']),
            'types' => ProductType::cases(),
        ]);
    }

    public function update(
        UpdateProductRequest $request,
        Product $product,
        UpdateProductPricesAction $updatePrices
    ): RedirectResponse {
        $data = $request->validated();
        $newPrice = round((float) $data['current_price'], 2);

        $product->update([
            'brand_id' => $data['brand_id'] ?? null,
            'type' => $data['type'],
            'name' => $data['name'],
            'sku' => $data['sku'],
            'size_kg' => $data['size_kg'] ?? null,
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        if ((float) $product->current_price !== $newPrice) {
            $updatePrices->execute([$product->id => $newPrice], $request->user());
        }

        Cache::forget(CacheKeys::activeProducts());

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Product {$product->name} updated.");
    }

    public function toggle(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);
        Cache::forget(CacheKeys::activeProducts());

        $state = $product->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "{$product->name} has been {$state}.");
    }
}
