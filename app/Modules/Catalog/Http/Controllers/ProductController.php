<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Core\Http\Concerns\ApiResponses;
use App\Modules\Catalog\Actions\GetActiveProductsAction;
use App\Modules\Catalog\Http\Resources\BannerResource;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Http\Resources\ProductResource;
use App\Modules\Catalog\Models\Banner;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class ProductController extends Controller
{
    use ApiResponses;

    /** GET /v1/products: active products with today's price (cached). */
    public function index(GetActiveProductsAction $action): JsonResponse
    {
        return $this->success(ProductResource::collection($action->execute()));
    }

    /** GET /v1/catalog: live banners, categories (with refill accordions), brands, active products, and delivery fee. */
    public function catalog(GetActiveProductsAction $action): JsonResponse
    {
        $products = $action->execute();
        $brands = Brand::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'slug']);

        $banners = Banner::query()
            ->active()
            ->ordered()
            ->get();

        $categories = Category::query()
            ->active()
            ->roots()
            ->ordered()
            ->with('activeChildren')
            ->get();

        return $this->success([
            'banners' => BannerResource::collection($banners),
            'categories' => CategoryResource::collection($categories),
            'brands' => $brands,
            'products' => ProductResource::collection($products),
            'delivery_fee' => (float) config('gasdelivery.delivery_fee', 0),
        ]);
    }
}
