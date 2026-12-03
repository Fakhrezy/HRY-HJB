<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutPageTest extends TestCase
{
    use RefreshDatabase;

    private function addToCart(int $qty = 2, int $stock = 5): ProductVariant
    {
        $v = ProductVariant::factory()->for(Product::factory()->state(['price' => 129000, 'weight_grams' => 300, 'is_active' => true]))->create();
        Stock::move($v, $stock, 'restock');
        $this->post('/keranjang', ['variant_id' => $v->id, 'qty' => $qty]);

        return $v;
    }

    public function test_empty_cart_redirects_to_cart(): void
    {
        $this->get('/checkout')->assertRedirect('/keranjang');
    }

    public function test_guest_sees_form_summary_and_weight(): void
    {
        $this->addToCart(2);

        $this->get('/checkout')->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('Rp 258.000')
            ->assertSee('shippingPicker(', false)
            ->assertSee('600', false); // berat 2 × 300 g untuk komponen ongkir
    }

    public function test_logged_in_user_is_prefilled(): void
    {
        $user = User::factory()->create(['phone' => '6281234567890', 'address' => 'Jl. Melati 1', 'destination_id' => '17473', 'destination_label' => 'RAJEG, TANGERANG']);
        $this->actingAs($user);
        $this->addToCart();

        $this->get('/checkout')->assertOk()
            ->assertSee('value="'.$user->email.'"', false)
            ->assertSee('value="081234567890"', false)
            ->assertSee('Jl. Melati 1')
            ->assertSee('RAJEG, TANGERANG');
    }

    public function test_stock_problem_sends_back_to_cart(): void
    {
        $v = $this->addToCart(3, 3);
        Stock::move($v, -1, 'sale_offline');

        $this->get('/checkout')->assertRedirect('/keranjang');
    }
}
