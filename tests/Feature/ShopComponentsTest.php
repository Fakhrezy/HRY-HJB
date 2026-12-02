<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_card_shows_name_meta_price_and_badge(): void
    {
        $product = Product::factory()->create(['name' => 'Gamis Linen Aira', 'slug' => 'gamis-linen-aira', 'material' => 'Linen premium', 'price' => 389000, 'is_new' => true]);
        $product->images()->create(['color' => 'Krem', 'path' => 'img/placeholder-product.svg']);

        $this->blade('<x-product-card :product="$p" />', ['p' => $product->load('images')])
            ->assertSee('Gamis Linen Aira')
            ->assertSee('Linen premium · Krem')
            ->assertSee('Rp 389.000')
            ->assertSee('New')
            ->assertSee('/produk/gamis-linen-aira');
    }

    public function test_breadcrumb_marks_last_item_current(): void
    {
        $this->blade('<x-breadcrumb :items="[\'Beranda\' => \'/\', \'Gamis\' => null]" />')
            ->assertSee('<li class="text-ink" aria-current="page">Gamis</li>', false)
            ->assertSee('href="/"', false);
    }
}
