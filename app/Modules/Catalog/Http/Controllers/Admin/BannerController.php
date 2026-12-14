<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Core\Services\ImageUploadService;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\Admin\StoreBannerRequest;
use App\Modules\Catalog\Http\Requests\Admin\UpdateBannerRequest;
use App\Modules\Catalog\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $images,
    ) {}
    public function index(): View
    {
        $banners = Banner::query()->ordered()->get();

        return view('admin.banners.index', [
            'banners' => $banners,
        ]);
    }

    public function store(StoreBannerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = $this->resolveImagePath($request, $data['image_url'] ?? null);

        $sortOrder = array_key_exists('sort_order', $data) && $data['sort_order'] !== null && $data['sort_order'] !== ''
            ? (int) $data['sort_order']
            : ((int) Banner::query()->max('sort_order')) + 1;

        Banner::create([
            'tag' => $data['tag'] ?? null,
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'cta_label' => $data['cta_label'] ?? null,
            'action_type' => $data['action_type'],
            'image_path' => $imagePath,
            'sort_order' => $sortOrder,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'Banner added and live in the mobile app.');
    }

    public function update(UpdateBannerRequest $request, Banner $banner): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = $banner->image_path;

        if ($request->hasFile('image') || ! empty($data['image_url'])) {
            $newPath = $this->resolveImagePath($request, $data['image_url'] ?? null);
            if ($newPath !== $banner->image_path) {
                $this->images->delete($banner->image_path, 'storage/banners/');
            }
            $imagePath = $newPath;
        }

        $banner->update([
            'tag' => $data['tag'] ?? null,
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'cta_label' => $data['cta_label'] ?? null,
            'action_type' => $data['action_type'],
            'image_path' => $imagePath,
            'sort_order' => (int) ($data['sort_order'] ?? $banner->sort_order),
            'is_active' => $request->boolean('is_active', $banner->is_active),
        ]);

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'Banner updated.');
    }

    public function toggle(Banner $banner): RedirectResponse
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('success', $banner->is_active ? 'Banner activated.' : 'Banner hidden.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->images->delete($banner->image_path, 'storage/banners/');

        $banner->delete();

        return back()->with('success', 'Banner deleted.');
    }

    private function resolveImagePath(StoreBannerRequest|UpdateBannerRequest $request, ?string $imageUrl): string
    {
        if ($request->hasFile('image')) {
            return $this->images->store($request->file('image'), 'banners');
        }

        return trim((string) $imageUrl);
    }
}
