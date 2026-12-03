<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\ShoppingCart;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShoppingCartTest extends TestCase
{
    use RefreshDatabase;

    private function variant(int $stock): ProductVariant
    {
        $v = ProductVariant::factory()->create();
        if ($stock) {
            Stock::move($v, $stock, 'restock');
        }

        return $v->fresh();
    }

    public function test_guest_cart_is_kept_by_session_token(): void
    {
        $this->assertNull(ShoppingCart::get());

        $cart = ShoppingCart::get(create: true);

        $this->assertSame($cart->id, ShoppingCart::get()->id);
        $this->assertNull($cart->user_id);
    }

    public function test_guest_cart_becomes_user_cart_on_login(): void
    {
        $user = User::factory()->create();
        $guest = Cart::create(['session_id' => 'tok', 'voucher_code' => 'HUREEYA10']);
        $guest->items()->create(['product_variant_id' => $this->variant(5)->id, 'qty' => 2]);

        $this->withSession(['cart_token' => 'tok'])->post('/masuk', ['email' => $user->email, 'password' => 'password']);

        $this->assertSame($user->id, $guest->fresh()->user_id);
        $this->assertSame($guest->id, ShoppingCart::get()->id);
    }

    public function test_guest_items_merge_into_existing_user_cart_capped_by_stock(): void
    {
        $user = User::factory()->create();
        [$a, $b, $soldOut] = [$this->variant(5), $this->variant(10), $this->variant(0)];

        $own = Cart::create(['user_id' => $user->id]);
        $own->items()->create(['product_variant_id' => $a->id, 'qty' => 4]);

        $guest = Cart::create(['session_id' => 'tok', 'voucher_code' => 'HUREEYA10']);
        $guest->items()->create(['product_variant_id' => $a->id, 'qty' => 3]);
        $guest->items()->create(['product_variant_id' => $b->id, 'qty' => 2]);
        $guest->items()->create(['product_variant_id' => $soldOut->id, 'qty' => 1]);

        $this->withSession(['cart_token' => 'tok'])->post('/masuk', ['email' => $user->email, 'password' => 'password']);

        $this->assertModelMissing($guest);
        $own->refresh();
        $this->assertSame([$a->id => 5, $b->id => 2], $own->items()->pluck('qty', 'product_variant_id')->all());
        $this->assertSame('HUREEYA10', $own->voucher_code);
    }
}
