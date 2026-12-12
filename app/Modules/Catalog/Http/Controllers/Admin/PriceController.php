<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\UpdateProductPricesAction;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Http\Requests\Admin\BulkUpdatePricesRequest;
use App\Modules\Catalog\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PriceController extends Controller
{
    public function index(): View
    {
        $products = Product::query()
            ->active()
            ->with([
                'brand:id,name',
                'prices' => fn ($query) => $query
                    ->with('setter:id,name')
                    ->where('effective_date', '>=', now()->subDays(60)->toDateString()),
            ])
            ->ordered()
            ->get();

        $groupedProducts = collect(ProductType::cases())
            ->mapWithKeys(fn (ProductType $type) => [
                $type->value => [
                    'type' => $type,
                    'products' => $products->where('type', $type)->values(),
                ],
            ])
            ->filter(fn (array $group) => $group['products']->isNotEmpty());

        $staleCount = $products->filter(fn (Product $product) => $product->isPriceStale())->count();

        return view('admin.prices.index', [
            'groupedProducts' => $groupedProducts,
            'staleCount' => $staleCount,
            'totalActiveCount' => $products->count(),
        ]);
    }

    public function update(BulkUpdatePricesRequest $request, UpdateProductPricesAction $action): RedirectResponse
    {
        $updated = $action->execute($request->validated('prices'), $request->user());

        $message = $updated > 0
            ? "Updated today's price for {$updated} ".($updated === 1 ? 'product' : 'products').'.'
            : "All submitted prices are already confirmed for today.";

        return back()->with('success', $message);
    }

    public function history(Product $product): View
    {
        $product->load('brand:id,name');
        $history = $product->prices()->with('setter:id,name')->paginate(25);

        return view('admin.prices.history', [
            'product' => $product,
            'history' => $history,
        ]);
    }
}
