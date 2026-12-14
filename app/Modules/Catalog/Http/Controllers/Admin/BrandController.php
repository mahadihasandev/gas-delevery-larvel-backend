<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Core\Support\CacheKeys;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\Admin\StoreBrandRequest;
use App\Modules\Catalog\Http\Requests\Admin\UpdateBrandRequest;
use App\Modules\Catalog\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(): View
    {
        $brands = Brand::query()
            ->withCount('products')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.brands.index', [
            'brands' => $brands,
        ]);
    }

    public function store(StoreBrandRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $name = trim((string) $data['name']);

        $brand = Brand::create([
            'name' => $name,
            'slug' => Brand::generateUniqueSlug($name),
            'is_active' => $request->boolean('is_active', true),
        ]);

        Cache::forget(CacheKeys::activeProducts());

        return back()->with('success', "Brand {$brand->name} added.");
    }

    public function update(UpdateBrandRequest $request, Brand $brand): RedirectResponse
    {
        $data = $request->validated();
        $name = trim((string) $data['name']);

        $brand->update([
            'name' => $name,
            'slug' => Brand::generateUniqueSlug($name, $brand->id),
            'is_active' => $request->boolean('is_active', $brand->is_active),
        ]);

        Cache::forget(CacheKeys::activeProducts());

        return back()->with('success', "Brand {$brand->name} updated.");
    }

    public function toggle(Brand $brand): RedirectResponse
    {
        $brand->update(['is_active' => ! $brand->is_active]);
        Cache::forget(CacheKeys::activeProducts());

        $state = $brand->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Brand {$brand->name} has been {$state}.");
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if ($brand->products()->exists()) {
            return back()->with('error', "Cannot delete {$brand->name} because products still use it. Deactivate it instead.");
        }

        $name = $brand->name;
        $brand->delete();
        Cache::forget(CacheKeys::activeProducts());

        return back()->with('success', "Brand {$name} deleted.");
    }
}
