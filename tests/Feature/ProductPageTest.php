<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_shows_product_variants_and_accordion(): void
    {
        $p = Product::factory()->create(['name' => 'Gamis Linen Aira', 'slug' => 'gamis-linen-aira', 'price' => 389000, 'details' => ['Linen premium'], 'care' => 'Cuci dingin']);
        $krem = ProductVariant::factory()->create(['product_id' => $p->id, 'color' => 'Krem', 'size' => 'M']);
        ProductVariant::factory()->create(['product_id' => $p->id, 'color' => 'Sage', 'size' => 'L']);
        Stock::move($krem, 5, 'restock');

        $this->get('/produk/gamis-linen-aira')
            ->assertOk()
            ->assertSee('<title>Gamis Linen Aira — ', false)
            ->assertSee('Rp 389.000')
            ->assertSee('aria-label="Krem"', false)
            ->assertSee('aria-label="Sage"', false)
            ->assertSee('Tersisa 5')
            ->assertSee('Linen premium')
            ->assertSee('Cuci dingin');
    }

    public function test_sold_out_variant_offers_restock_notification(): void
    {
        $p = Product::factory()->create(['slug' => 'pashmina-habis']);
        ProductVariant::factory()->create(['product_id' => $p->id, 'color' => 'Hitam', 'size' => 'All size']);

        $this->get('/produk/pashmina-habis')
            ->assertOk()
            ->assertSee('Habis')
            ->assertSee('Kabari saya')
            ->assertSee('name="phone"', false);
    }

    public function test_inactive_product_is_not_found(): void
    {
        Product::factory()->create(['slug' => 'arsip', 'is_active' => false]);

        $this->get('/produk/arsip')->assertNotFound();
    }
}
