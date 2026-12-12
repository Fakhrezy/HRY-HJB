<?php

namespace Tests\Feature\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create()->forceFill(['role' => 'admin']);
        $admin->save();
        $this->actingAs($admin);
    }

    public function test_brand_crud_with_auto_slug_and_logo(): void
    {
        Storage::fake('public');

        $this->post('/admin/brand', ['name' => 'LS Hijab', 'sort' => 2, 'is_active' => '1', 'logo' => UploadedFile::fake()->image('ls.png')])
            ->assertRedirect('/admin/brand');
        $brand = Brand::sole();
        $this->assertSame(['ls-hijab', 2, true], [$brand->slug, $brand->sort, $brand->is_active]);
        Storage::disk('public')->assertExists($brand->logo);

        $this->get('/admin/brand')->assertOk()->assertSee('LS Hijab');
        $this->put("/admin/brand/{$brand->id}", ['name' => 'LS Hijab', 'slug' => 'ls', 'is_active' => '0'])->assertRedirect();
        $this->assertSame(['ls', false], [$brand->fresh()->slug, $brand->fresh()->is_active]);

        $this->post('/admin/brand', ['name' => 'Lain', 'slug' => 'ls'])->assertSessionHasErrors('slug');
    }

    public function test_brand_or_category_in_use_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->delete("/admin/brand/{$product->brand_id}")->assertSessionHasErrors('brand');
        $this->delete("/admin/kategori/{$product->category_id}")->assertSessionHasErrors('category');
        $this->assertModelExists($product->brand);
        $this->assertModelExists($product->category);

        $unused = Brand::factory()->create();
        $this->delete("/admin/brand/{$unused->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($unused);
    }

    public function test_category_tree_two_levels_order_and_active_flag(): void
    {
        $this->post('/admin/kategori', ['name' => 'Hijab', 'sort' => 1, 'is_active' => '1'])->assertRedirect('/admin/kategori');
        $parent = Category::sole();
        $this->post('/admin/kategori', ['name' => 'Pashmina', 'parent_id' => $parent->id, 'is_active' => '0']);
        $child = Category::where('slug', 'pashmina')->sole();
        $this->assertSame([$parent->id, false], [$child->parent_id, $child->is_active]);

        // Anak tidak bisa jadi induk; induk yang punya anak tidak bisa jadi anak; parent tidak dirinya sendiri.
        $this->post('/admin/kategori', ['name' => 'Cucu', 'parent_id' => $child->id])->assertSessionHasErrors('parent_id');
        $other = Category::factory()->create();
        $this->put("/admin/kategori/{$parent->id}", ['name' => 'Hijab', 'parent_id' => $other->id])->assertSessionHasErrors('parent_id');
        $this->put("/admin/kategori/{$other->id}", ['name' => $other->name, 'parent_id' => $other->id])->assertSessionHasErrors('parent_id');

        $this->delete("/admin/kategori/{$parent->id}")->assertSessionHasErrors('category');
        $this->get('/admin/kategori')->assertOk()->assertSeeInOrder(['Hijab', '— Pashmina']);
    }
}
