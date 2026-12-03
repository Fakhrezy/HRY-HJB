<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private function variant(int $stock, int $price = 129000, bool $active = true): ProductVariant
    {
        $v = ProductVariant::factory()->for(Product::factory()->state(['price' => $price, 'is_active' => $active]))->create();
        if ($stock) {
            Stock::move($v, $stock, 'restock');
        }

        return $v->fresh();
    }

    public function test_empty_cart_message_and_checkout_disabled(): void
    {
        $this->get('/keranjang')->assertOk()
            ->assertSee('Keranjang Anda masih kosong.')
            ->assertSee('disabled', false)
            ->assertDontSee(url('/checkout'));
    }

    public function test_add_merges_same_variant_and_shows_line_and_unit_price(): void
    {
        $v = $this->variant(5);

        $this->post('/keranjang', ['variant_id' => $v->id, 'qty' => 1])->assertRedirect('/keranjang');
        $this->post('/keranjang', ['variant_id' => $v->id, 'qty' => 2]);

        $this->assertSame(3, Cart::sole()->items()->sole()->qty);
        $this->get('/keranjang')->assertSee('Rp 387.000')->assertSee('Rp 129.000 / pcs')->assertSee(url('/checkout'));
    }

    public function test_cannot_exceed_stock_or_add_sold_out_or_inactive(): void
    {
        $v = $this->variant(2);
        $this->post('/keranjang', ['variant_id' => $v->id, 'qty' => 3])->assertSessionHasErrors(['qty' => 'Stok tidak cukup. Tersisa 2.']);

        $this->post('/keranjang', ['variant_id' => $this->variant(0)->id, 'qty' => 1])->assertSessionHasErrors(['qty' => 'Maaf, varian ini sedang habis.']);
        $this->post('/keranjang', ['variant_id' => $this->variant(5, active: false)->id, 'qty' => 1])->assertSessionHasErrors('qty');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_update_and_remove_items(): void
    {
        $v = $this->variant(3);
        $this->post('/keranjang', ['variant_id' => $v->id, 'qty' => 1]);
        $item = Cart::sole()->items()->sole();

        $this->patch("/keranjang/{$item->id}", ['qty' => 3])->assertRedirect('/keranjang');
        $this->assertSame(3, $item->fresh()->qty);
        $this->patch("/keranjang/{$item->id}", ['qty' => 4])->assertSessionHasErrors('qty');
        $this->patch("/keranjang/{$item->id}", ['qty' => 0])->assertSessionHasErrors('qty');

        $this->delete("/keranjang/{$item->id}")->assertRedirect('/keranjang');
        $this->assertModelMissing($item);
    }

    public function test_cannot_touch_someone_elses_item(): void
    {
        $other = Cart::create(['user_id' => User::factory()->create()->id]);
        $item = $other->items()->create(['product_variant_id' => $this->variant(5)->id, 'qty' => 1]);

        $this->patch("/keranjang/{$item->id}", ['qty' => 2])->assertNotFound();
        $this->delete("/keranjang/{$item->id}")->assertNotFound();
        $this->assertModelExists($item);
    }

    public function test_stock_dropped_after_adding_blocks_checkout(): void
    {
        $v = $this->variant(5);
        $this->post('/keranjang', ['variant_id' => $v->id, 'qty' => 4]);
        Stock::move($v, -3, 'sale_offline');

        $this->get('/keranjang')->assertSee('Stok tersisa 2')->assertDontSee(url('/checkout'));
    }

    public function test_reseller_sees_wholesale_prices_in_cart(): void
    {
        $this->actingAs(User::factory()->reseller('approved', 10)->create());
        $this->post('/keranjang', ['variant_id' => $this->variant(5, 389000)->id, 'qty' => 1]);

        $this->get('/keranjang')->assertSee('Rp 350.100')->assertDontSee('Rp 389.000');
    }

    public function test_navbar_badge_counts_cart_lines(): void
    {
        $this->get('/')->assertSee('aria-label="Keranjang"', false);

        $this->post('/keranjang', ['variant_id' => $this->variant(5)->id, 'qty' => 3]);
        $this->post('/keranjang', ['variant_id' => $this->variant(5)->id, 'qty' => 1]);

        $this->get('/')->assertSee('aria-label="Keranjang, 2 item"', false);
    }
}