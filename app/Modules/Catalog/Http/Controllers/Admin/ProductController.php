<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Core\Services\ImageUploadService;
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
    public function __construct(
        private readonly ImageUploadService $images,
    ) {}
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

        $products = $query->latest('id')->paginate(30)->withQueryString();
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
        $imagePath = $this->resolveProductImagePath($request, $data['image_url'] ?? null);
        $isAccessory = (string) $data['type'] === ProductType::Accessory->value;
        $sizeKg = $isAccessory ? null : (isset($data['size_kg']) ? (float) $data['size_kg'] : null);
        $brandName = ! empty($data['brand_id'])
            ? Brand::query()->whereKey($data['brand_id'])->value('name')
            : null;
        $sku = filled($data['sku'] ?? null)
            ? strtoupper(trim((string) $data['sku']))
            : Product::generateUniqueSku((string) $data['name'], $sizeKg, null, $brandName);
        $sortOrder = array_key_exists('sort_order', $data) && $data['sort_order'] !== null && $data['sort_order'] !== ''
            ? (int) $data['sort_order']
            : Product::nextSortOrder();

        $product = DB::transaction(function () use ($data, $request, $imagePath, $sizeKg, $sku, $sortOrder): Product {
            $product = Product::create([
                'brand_id' => $data['brand_id'] ?? null,
                'type' => $data['type'],
                'name' => $data['name'],
                'sku' => $sku,
                'size_kg' => $sizeKg,
                'description' => $data['description'] ?? null,
                'image_path' => $imagePath,
                'current_price' => round((float) $data['current_price'], 2),
                'price_updated_at' => now(),
                'sort_order' => $sortOrder,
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
            ->with('success', "Product {$product->name} created (SKU: {$product->sku}).");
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
        $imagePath = $product->image_path;

        if ($request->boolean('remove_image') && ! $request->hasFile('image')) {
            $this->images->delete($product->image_path, 'storage/products/');
            $imagePath = null;
        } elseif ($request->hasFile('image') || ! empty($data['image_url'])) {
            $newImage = $this->resolveProductImagePath($request, $data['image_url'] ?? null);
            if ($newImage !== $product->image_path) {
                $this->images->delete($product->image_path, 'storage/products/');
            }
            $imagePath = $newImage;
        }

        $isAccessory = (string) $data['type'] === ProductType::Accessory->value;
        $sizeKg = $isAccessory ? null : (isset($data['size_kg']) ? (float) $data['size_kg'] : null);
        $brandId = $data['brand_id'] ?? null;
        $nameChanged = trim((string) $data['name']) !== trim((string) $product->name);
        $weightChanged = (float) ($sizeKg ?? 0) !== (float) ($product->size_kg ?? 0);
        $brandChanged = (int) ($brandId ?? 0) !== (int) ($product->brand_id ?? 0);

        if (filled($data['sku'] ?? null)) {
            $sku = strtoupper(trim((string) $data['sku']));
        } elseif ($nameChanged || $weightChanged || $brandChanged || blank($product->sku)) {
            $brandName = $brandId ? Brand::query()->whereKey($brandId)->value('name') : null;
            $sku = Product::generateUniqueSku((string) $data['name'], $sizeKg, $product->id, $brandName);
        } else {
            $sku = $product->sku;
        }

        $product->update([
            'brand_id' => $brandId,
            'type' => $data['type'],
            'name' => $data['name'],
            'sku' => $sku,
            'size_kg' => $sizeKg,
            'description' => $data['description'] ?? null,
            'image_path' => $imagePath,
            'sort_order' => array_key_exists('sort_order', $data) && $data['sort_order'] !== null && $data['sort_order'] !== ''
                ? (int) $data['sort_order']
                : $product->sort_order,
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

    private function resolveProductImagePath(StoreProductRequest|UpdateProductRequest $request, ?string $imageUrl): ?string
    {
        if ($request->hasFile('image')) {
            return $this->images->store($request->file('image'), 'products');
        }

        $trimmed = trim((string) $imageUrl);

        return $trimmed !== '' ? $trimmed : null;
    }
}
