<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, array $attrs = [], array $variant = []): Product
    {
        $p = Product::factory()->create(['name' => $name, 'slug' => str($name)->slug()] + $attrs);
        ProductVariant::factory()->create(['product_id' => $p->id] + $variant);

        return $p;
    }

    public function test_filters_by_brand_and_price(): void
    {
        $kazami = Brand::factory()->create(['slug' => 'kazami']);
        $tiws = Brand::factory()->create(['slug' => 'tiws']);
        $this->product('Kazami Murah', ['brand_id' => $kazami->id, 'price' => 90000]);
        $this->product('Kazami Mahal', ['brand_id' => $kazami->id, 'price' => 300000]);
        $this->product('Tiws Murah', ['brand_id' => $tiws->id, 'price' => 95000]);

        $this->get('/katalog?brand[]=kazami&min=50000&max=100000')
            ->assertOk()
            ->assertSee('Kazami Murah')
            ->assertDontSee('Kazami Mahal')
            ->assertDontSee('Tiws Murah');
    }

    public function test_parent_category_includes_children_and_hides_inactive(): void
    {
        $hijab = Category::factory()->create(['slug' => 'hijab']);
        $pashmina = Category::factory()->create(['slug' => 'pashmina', 'parent_id' => $hijab->id]);
        $gamis = Category::factory()->create(['slug' => 'gamis']);
        $this->product('Pashmina Aisha', ['category_id' => $pashmina->id]);
        $this->product('Gamis Aira', ['category_id' => $gamis->id]);
        $this->product('Pashmina Lama', ['category_id' => $pashmina->id, 'is_active' => false]);

        $this->get('/katalog/hijab')->assertOk()
            ->assertSee('Pashmina Aisha')->assertDontSee('Gamis Aira')->assertDontSee('Pashmina Lama');

        $gamis->update(['is_active' => false]);
        $this->get('/katalog/gamis')->assertNotFound();
    }

    public function test_search_color_size_material_and_sort(): void
    {
        $this->product('Pashmina Voile Aisha', ['material' => 'Voile', 'price' => 109000], ['color' => 'Krem', 'size' => 'All size']);
        $this->product('Gamis Satin Kirana', ['material' => 'Satin', 'price' => 459000], ['color' => 'Hitam', 'size' => 'M']);
        $this->product('Pashmina Satin Rania', ['material' => 'Satin', 'price' => 99000], ['color' => 'Krem', 'size' => 'All size']);

        $this->get('/katalog?q=pashmina')->assertSee('Pashmina Voile Aisha')->assertDontSee('Gamis Satin Kirana');
        $this->get('/katalog?warna[]=Hitam')->assertSee('Gamis Satin Kirana')->assertDontSee('Pashmina Voile Aisha');
        $this->get('/katalog?ukuran=M')->assertSee('Gamis Satin Kirana')->assertDontSee('Pashmina Satin Rania');
        $this->get('/katalog?bahan[]=Satin&warna[]=Krem')->assertSee('Pashmina Satin Rania')->assertDontSee('Pashmina Voile Aisha')->assertDontSee('Gamis Satin Kirana');
        $this->get('/katalog?urut=termurah')->assertSeeInOrder(['Pashmina Satin Rania', 'Pashmina Voile Aisha', 'Gamis Satin Kirana']);
    }

    public function test_sidebar_lists_facets_with_counts_and_slider_ends_mean_no_limit(): void
    {
        $kazami = Brand::factory()->create(['name' => 'Kazami', 'slug' => 'kazami']);
        $tiws = Brand::factory()->create(['name' => 'TIWS', 'slug' => 'tiws']);
        $this->product('Kazami Satu', ['brand_id' => $kazami->id]);
        $this->product('Kazami Dua', ['brand_id' => $kazami->id]);
        $this->product('Gamis Mewah', ['brand_id' => $tiws->id, 'price' => 750000]);

        $this->get('/katalog?brand[]=kazami')
            ->assertSee('name="brand[]" value="kazami" class="checkbox" checked', false)
            ->assertSeeInOrder(['Kazami', '2', 'TIWS', '1'])
            ->assertSee('Hapus semua');

        $this->get('/katalog?min=50000&max=500000')->assertSee('Gamis Mewah');
    }

    public function test_paginates_twelve_per_page(): void
    {
        foreach (range(1, 13) as $i) {
            $this->product("Produk Nomor $i");
        }

        $this->get('/katalog')->assertSee('Menampilkan 1–12 dari 13')->assertSee('Berikutnya');
        $this->get('/katalog?page=2')->assertSee('Menampilkan 13–13 dari 13');
    }
}
