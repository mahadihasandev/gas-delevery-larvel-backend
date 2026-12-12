<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_edit_toggle_and_delete_accordion_categories(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        // View App Categories page
        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('App Categories');

        // Create parent Accordion category with uploaded image
        $file = UploadedFile::fake()->image('refills.jpg', 640, 420);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'All Refill Cylinders',
                'subtitle' => 'All 7 LPG brands',
                'is_accordion' => '1',
                'filter_type' => 'refill',
                'sort_order' => 1,
                'is_active' => '1',
                'image' => $file,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $parent = Category::query()->where('name', 'All Refill Cylinders')->firstOrFail();
        $this->assertTrue($parent->is_accordion);
        $this->assertStringStartsWith('storage/categories/', (string) $parent->image_path);

        // Add child refill item inside the accordion
        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'parent_id' => $parent->id,
                'name' => 'Omera 12kg Refill',
                'subtitle' => 'Fast swap',
                'filter_type' => 'refill',
                'search_keyword' => 'Omera',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $child = Category::query()->where('parent_id', $parent->id)->firstOrFail();

        // Edit child item
        $this->actingAs($admin)
            ->put(route('admin.categories.update', $child), [
                'parent_id' => $parent->id,
                'name' => 'Omera LPG Refill',
                'subtitle' => 'Updated subtitle',
                'filter_type' => 'refill',
                'search_keyword' => 'Omera',
                'sort_order' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSame('Omera LPG Refill', $child->fresh()->name);

        // Public catalog exposes nested accordion category + child
        $this->getJson('/api/v1/catalog')
            ->assertOk()
            ->assertJsonPath('data.categories.0.name', 'All Refill Cylinders')
            ->assertJsonPath('data.categories.0.is_accordion', true)
            ->assertJsonPath('data.categories.0.children.0.name', 'Omera LPG Refill');

        // Hide child removes it from public catalog
        $this->actingAs($admin)
            ->patch(route('admin.categories.toggle', $child))
            ->assertRedirect(route('admin.categories.index'));

        $this->getJson('/api/v1/catalog')
            ->assertOk()
            ->assertJsonCount(0, 'data.categories.0.children');

        // Delete parent cascades to children
        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $parent))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $parent->id]);
        $this->assertDatabaseMissing('categories', ['id' => $child->id]);
    }
}
