<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ResellerLevel;
use App\Models\User;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickOrderTest extends TestCase
{
    use RefreshDatabase;

    private function reseller(string $status = 'approved'): User
    {
        $level = ResellerLevel::create(['name' => 'Gold', 'discount_percent' => 20]);

        return User::factory()->create(['phone' => '6281234567890'])
            ->forceFill(['role' => 'reseller', 'reseller_status' => $status, 'reseller_level_id' => $level->id]);
    }

    private function variant(int $stock = 10, array $product = []): ProductVariant
    {
        $v = ProductVariant::factory()->for(Product::factory()->state($product + ['price' => 100000, 'weight_grams' => 300]))->create();
        Stock::move($v, $stock, 'restock');

        return $v;
    }

    public function test_only_approved_reseller_can_open(): void
    {
        $this->get('/order-cepat')->assertRedirect('/masuk');
        $this->actingAs(User::factory()->create())->get('/order-cepat')->assertForbidden();
        $this->actingAs(tap($this->reseller('pending'))->save())->get('/order-cepat')->assertForbidden();
    }

    public function test_page_lists_variants_with_wholesale_price_and_stock(): void
    {
        $user = tap($this->reseller())->save();
        $v = $this->variant(7, ['name' => 'Pashmina Silk']);
        $out = $this->variant(0);
        $hidden = $this->variant(5, ['brand_id' => Brand::factory()->create(['is_active' => false])->id, 'name' => 'Brand Mati']);

        $this->actingAs($user)->get('/order-cepat')->assertOk()
            ->assertSee('Pashmina Silk')->assertSee('Rp 80.000')->assertSee('Stok 7')->assertSee('Habis')
            ->assertSee('name="qty['.$v->id.']"', false)
            ->assertDontSee('Brand Mati');
        $this->actingAs($user)->get('/')->assertSee('Order Cepat');
    }

    public function test_shipping_form_is_prefilled_from_profile(): void
    {
        $user = $this->reseller();
        $user->fill(['address' => 'Jl. Melati 1', 'destination_id' => '31555', 'destination_label' => 'RAJEG, TANGERANG'])->save();

        $this->actingAs($user)->get('/order-cepat')->assertOk()
            ->assertSee('value="081234567890"', false)->assertSee('Jl. Melati 1')
            ->assertSee('RAJEG, TANGERANG')->assertSee('name="destination_id"', false);
    }
}
