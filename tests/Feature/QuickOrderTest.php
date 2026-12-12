<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ResellerLevel;
use App\Models\User;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class QuickOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.rajaongkir.key' => 'k', 'shop.shipping_origin_id' => '17473', 'cache.default' => 'array']);
        Http::fake(['rajaongkir.komerce.id/*' => Http::response(['meta' => ['status' => 'success'], 'data' => [
            ['name' => 'J&T Express', 'code' => 'jnt', 'service' => 'EZ', 'description' => 'Reguler', 'cost' => 45000, 'etd' => '2-3 day'],
        ]])]);
    }

    private function form(array $qty, array $overrides = []): array
    {
        return $overrides + ['qty' => $qty, 'recipient_name' => 'Siti', 'phone' => '0812 3456 7890', 'address' => 'Jl. Melati 1',
            'destination_id' => '31555', 'destination_label' => 'RAJEG, TANGERANG', 'shipping' => 'jnt|EZ'];
    }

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

    public function test_submit_saves_awaiting_confirmation_order_without_touching_stock(): void
    {
        $user = tap($this->reseller())->save();
        $variants = collect(range(1, 12))->map(fn () => $this->variant(10));
        $qty = $variants->mapWithKeys(fn ($v) => [$v->id => 2])->all() + [999999 => 0];

        $this->actingAs($user)->post('/order-cepat', $this->form($qty))->assertRedirect()->assertSessionHasNoErrors();

        $order = Order::sole();
        $this->assertSame(['reseller_quick', 'awaiting_confirmation', $user->id, $user->email, '6281234567890'],
            [$order->type, $order->status, $order->user_id, $order->email, $order->phone]);
        $this->assertSame(12, $order->items()->count());
        $this->assertSame(12 * 2 * 80000, $order->subtotal);           // harga grosir Gold −20%
        $this->assertSame(12 * 2 * 80000 + 45000, $order->total);
        $this->assertSame(12 * 2 * 300, $order->total_weight_grams);
        $this->assertNull($order->payment_expires_at);
        $this->assertTrue($variants->every(fn ($v) => $v->fresh()->stock === 10));
        $this->assertDatabaseMissing('stock_movements', ['order_id' => $order->id]);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'rajaongkir') && (int) $r['weight'] === 8000);
    }

    public function test_qty_over_stock_or_empty_is_rejected(): void
    {
        $user = tap($this->reseller())->save();
        $v = $this->variant(3, ['name' => 'Gamis Aira']);

        $this->actingAs($user)->post('/order-cepat', $this->form([$v->id => 4]))
            ->assertSessionHasErrors(['order' => 'Jumlah melebihi stok: Gamis Aira '.$v->color.'/'.$v->size.' (stok 3).']);
        $this->actingAs($user)->post('/order-cepat', $this->form([$v->id => 0]))->assertSessionHasErrors('order');
        $this->actingAs($user)->post('/order-cepat', $this->form([$v->id => 1], ['shipping' => 'jnt|YES']))->assertSessionHasErrors('shipping');

        $this->assertSame(0, Order::count());
    }

    public function test_non_reseller_cannot_submit(): void
    {
        $v = $this->variant(3);

        $this->actingAs(User::factory()->create())->post('/order-cepat', $this->form([$v->id => 1]))->assertForbidden();
        $this->assertSame(0, Order::count());
    }
}
