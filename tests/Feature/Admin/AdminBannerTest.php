<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Catalog\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_home_banners_and_public_catalog_exposes_active_banners(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Admin views banners page
        $this->actingAs($admin)
            ->get(route('admin.banners.index'))
            ->assertOk()
            ->assertSee('Home Banners');

        // Admin uploads a new banner image
        $file = UploadedFile::fake()->image('promo-banner.jpg', 1200, 600);

        $this->actingAs($admin)
            ->post(route('admin.banners.store'), [
                'tag' => 'FLASH DEAL',
                'title' => 'Express 12kg Refill Offer',
                'subtitle' => 'Delivered in 30 minutes across Dhaka',
                'cta_label' => 'Order Now',
                'action_type' => 'refill',
                'sort_order' => 1,
                'is_active' => '1',
                'image' => $file,
            ])
            ->assertRedirect(route('admin.banners.index'));

        $banner = Banner::query()->where('title', 'Express 12kg Refill Offer')->firstOrFail();
        $this->assertTrue($banner->is_active);
        $this->assertStringStartsWith('storage/banners/', $banner->image_path);

        // Public catalog endpoint returns active banner
        $this->getJson('/api/v1/catalog')
            ->assertOk()
            ->assertJsonPath('data.banners.0.title', 'Express 12kg Refill Offer')
            ->assertJsonPath('data.banners.0.action_type', 'refill');

        // Toggle banner inactive removes it from public catalog
        $this->actingAs($admin)
            ->patch(route('admin.banners.toggle', $banner))
            ->assertRedirect(route('admin.banners.index'));

        $this->assertFalse($banner->fresh()->is_active);

        $this->getJson('/api/v1/catalog')
            ->assertOk()
            ->assertJsonCount(0, 'data.banners');

        // Delete banner
        $this->actingAs($admin)
            ->delete(route('admin.banners.destroy', $banner))
            ->assertRedirect(route('admin.banners.index'));

        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
    }
}
