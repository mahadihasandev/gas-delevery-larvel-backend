<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\Admin\StoreCategoryRequest;
use App\Modules\Catalog\Http\Requests\Admin\UpdateCategoryRequest;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->roots()
            ->ordered()
            ->with(['brand', 'children.brand'])
            ->get();

        $brands = Brand::query()->orderBy('id')->get(['id', 'name']);

        return view('admin.categories.index', [
            'categories' => $categories,
            'brands' => $brands,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $parentId = $data['parent_id'] ?? null;
        $imagePath = $this->resolveImagePath($request, $data['image_url'] ?? null);

        Category::create([
            'parent_id' => $parentId,
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'subtitle' => $data['subtitle'] ?? null,
            'image_path' => $imagePath,
            'is_accordion' => $parentId ? false : $request->boolean('is_accordion', false),
            'filter_type' => $data['filter_type'],
            'brand_id' => $data['brand_id'] ?? null,
            'search_keyword' => isset($data['search_keyword']) && trim($data['search_keyword']) !== ''
                ? trim($data['search_keyword'])
                : null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Category created and synced to the mobile app.');
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        $parentId = $data['parent_id'] ?? null;
        $imagePath = $category->image_path;

        if ($request->hasFile('image') || ! empty($data['image_url'])) {
            $newPath = $this->resolveImagePath($request, $data['image_url'] ?? null);
            if ($newPath !== $category->image_path && $category->image_path && str_starts_with($category->image_path, 'storage/categories/')) {
                Storage::disk('public')->delete(str_replace('storage/', '', $category->image_path));
            }
            $imagePath = $newPath;
        }

        $category->update([
            'parent_id' => $parentId,
            'name' => $data['name'],
            'subtitle' => $data['subtitle'] ?? null,
            'image_path' => $imagePath,
            'is_accordion' => $parentId ? false : $request->boolean('is_accordion', false),
            'filter_type' => $data['filter_type'],
            'brand_id' => $data['brand_id'] ?? null,
            'search_keyword' => isset($data['search_keyword']) && trim($data['search_keyword']) !== ''
                ? trim($data['search_keyword'])
                : null,
            'sort_order' => (int) ($data['sort_order'] ?? $category->sort_order),
            'is_active' => $request->boolean('is_active', $category->is_active),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Category updated.');
    }

    public function toggle(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', $category->is_active ? 'Category activated.' : 'Category hidden.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->image_path && str_starts_with($category->image_path, 'storage/categories/')) {
            Storage::disk('public')->delete(str_replace('storage/', '', $category->image_path));
        }

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    private function resolveImagePath(StoreCategoryRequest|UpdateCategoryRequest $request, ?string $imageUrl): ?string
    {
        if ($request->hasFile('image')) {
            $stored = $request->file('image')->store('categories', 'public');

            return 'storage/'.$stored;
        }

        $trimmed = trim((string) $imageUrl);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
