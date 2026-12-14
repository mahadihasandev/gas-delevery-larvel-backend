<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Models\Banner;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Http\Response;

/**
 * Serves uploaded images stored as data URIs (used on read-only Vercel serverless)
 * over clean, cacheable HTTP URLs compatible with browsers and Android Coil.
 */
class MediaController extends Controller
{
    public function banner(Banner $banner): Response
    {
        return $this->serveDataUri($banner->image_path);
    }

    public function product(Product $product): Response
    {
        return $this->serveDataUri($product->image_path);
    }

    public function category(Category $category): Response
    {
        return $this->serveDataUri($category->image_path);
    }

    public function userAvatar(User $user): Response
    {
        return $this->serveDataUri($user->google_avatar_url);
    }

    private function serveDataUri(?string $path): Response
    {
        if ($path === null || ! str_starts_with($path, 'data:')) {
            abort(404);
        }

        if (! preg_match('#^data:(image/[a-zA-Z0-9.+-]+);base64,(.+)$#s', $path, $matches)) {
            abort(404);
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false) {
            abort(404);
        }

        return response($binary, 200, [
            'Content-Type' => $matches[1],
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
