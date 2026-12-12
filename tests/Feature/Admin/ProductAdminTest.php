<?php

namespace Tests\Feature\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $admin = User::factory()->create()->forceFill(['role' => 'admin']);
        $admin->save();
        $this->actingAs($admin);
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Gamis Linen Aira', 'brand_id' => Brand::factory()->create()->id, 'category_id' => Category::factory()->create()->id,
            'price' => 389000, 'weight_grams' => 600, 'details' => "Linen premium\n\nKancing depan", 'is_active' => '1',
            'variants' => [
                ['color' => 'Krem', 'color_hex' => '#eee8db', 'size' => 'M', 'sku' => ''],
                ['color' => 'Krem', 'size' => 'L', 'sku' => 'AIRA-KRM-L', 'stock' => 99],
            ],
        ];
    }

    public function test_create_product_with_variants_without_stock_and_resized_photos(): void
    {
        $this->post('/admin/produk', $this->payload(['images' => [UploadedFile::fake()->image('a.jpg', 2400, 3000), UploadedFile::fake()->image('b.png', 800, 1000)]]))
            ->assertRedirect()->assertSessionHasNoErrors();

        $p = Product::sole();
        $this->assertSame(['gamis-linen-aira', ['Linen premium', 'Kancing depan'], true], [$p->slug, $p->details, $p->is_active]);
        $this->assertSame([0, 0], $p->variants()->pluck('stock')->all()); // stok hanya lewat menu Stok
        $this->assertSame("HRY-{$p->id}-KREM-M", $p->variants()->where('size', 'M')->value('sku'));
        $this->assertSame(2, $p->images()->count());
        $img = $p->images()->first();
        Storage::disk('public')->assertExists($img->path);
        $this->assertStringEndsWith('.webp', $img->path);
        $this->assertSame(1200, getimagesizefromstring(Storage::disk('public')->get($img->path))[0]);

        $this->get('/admin/produk?q=Aira')->assertOk()->assertSee('Gamis Linen Aira');
        $this->get('/admin/produk?q=Zzz')->assertOk()->assertDontSee('Gamis Linen Aira');
    }

    public function test_update_removes_unused_variant_but_keeps_one_with_stock_history(): void
    {
        $this->post('/admin/produk', $this->payload());
        $p = Product::sole();
        [$m, $l] = [$p->variants()->where('size', 'M')->sole(), $p->variants()->where('size', 'L')->sole()];
        Stock::move($l, 5, 'restock');

        $base = $this->payload(['brand_id' => $p->brand_id, 'category_id' => $p->category_id]);
        // Buang M (belum ada riwayat) → terhapus; tambah XL.
        $this->put("/admin/produk/{$p->slug}", ['variants' => [['id' => $l->id, 'color' => 'Krem', 'size' => 'L', 'sku' => $l->sku], ['color' => 'Krem', 'size' => 'XL']]] + $base)
            ->assertSessionHasNoErrors();
        $this->assertModelMissing($m);
        $this->assertSame(['L', 'XL'], $p->variants()->orderBy('id')->pluck('size')->all());
        $this->assertSame(5, $l->fresh()->stock);

        // Buang L (punya riwayat) → ditolak, tidak ada yang berubah.
        $this->put("/admin/produk/{$p->slug}", ['variants' => [['color' => 'Hitam', 'size' => 'M']]] + $base)->assertSessionHasErrors('variants');
        $this->assertModelExists($l);
        $this->assertSame(2, $p->variants()->count());

        $this->put("/admin/produk/{$p->slug}", ['variants' => [['color' => 'A', 'size' => 'M'], ['color' => 'a', 'size' => 'M ']]] + $base)->assertSessionHasErrors('variants');
    }

    public function test_remove_image(): void
    {
        $this->post('/admin/produk', $this->payload(['images' => [UploadedFile::fake()->image('a.jpg')]]));
        $p = Product::sole();
        $img = $p->images()->sole();

        $this->put("/admin/produk/{$p->slug}", ['remove_images' => [$img->id], 'variants' => $p->variants->map->only('id', 'color', 'size', 'sku')->all()]
            + $this->payload(['brand_id' => $p->brand_id, 'category_id' => $p->category_id]))->assertSessionHasNoErrors();

        $this->assertModelMissing($img);
        Storage::disk('public')->assertMissing($img->path);
        $this->get("/admin/produk/{$p->slug}/edit")->assertOk()->assertSee('Barang Masuk')->assertViewHas('product', fn ($prod) => $prod->variants->count() === 2);
    }

    public function test_photos_can_be_linked_to_a_variant_color(): void
    {
        $this->post('/admin/produk', $this->payload(['images' => [UploadedFile::fake()->image('a.jpg')]]));
        $p = Product::sole();
        $old = $p->images()->sole();
        $base = ['variants' => $p->variants->map->only('id', 'color', 'size', 'sku')->all()] + $this->payload(['brand_id' => $p->brand_id, 'category_id' => $p->category_id]);

        $this->put("/admin/produk/{$p->slug}", ['image_colors' => [$old->id => 'Krem'], 'new_images_color' => 'Krem', 'images' => [UploadedFile::fake()->image('b.jpg')]] + $base)
            ->assertSessionHasNoErrors();
        $this->assertSame(['Krem', 'Krem'], $p->images()->orderBy('id')->pluck('color')->all());

        // Warna yang bukan milik varian produk ini diabaikan (foto untuk semua warna).
        $this->put("/admin/produk/{$p->slug}", ['image_colors' => [$old->id => 'Ungu']] + $base);
        $this->assertNull($old->fresh()->color);
        $this->get("/admin/produk/{$p->slug}/edit")->assertOk()->assertSee('Warna untuk foto baru')->assertSee('name="image_colors['.$old->id.']"', false);
    }
}
