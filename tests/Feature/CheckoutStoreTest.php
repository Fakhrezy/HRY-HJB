<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.rajaongkir.key' => 'k', 'shop.shipping_origin_id' => '17473', 'cache.default' => 'array', 'services.midtrans.server_key' => 'SB-Mid-server-test']);
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-tok', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-tok'], 201), 'rajaongkir.komerce.id/*' => Http::response(['meta' => ['status' => 'success'], 'data' => [
            ['name' => 'J&T Express', 'code' => 'jnt', 'service' => 'EZ', 'description' => 'Reguler', 'cost' => 18000, 'etd' => '2-3 day'],
        ]])]);
    }

    private function variant(int $price, int $stock = 10): ProductVariant
    {
        $v = ProductVariant::factory()->for(Product::factory()->state(['price' => $price, 'weight_grams' => 300, 'is_active' => true]))->create();
        Stock::move($v, $stock, 'restock');

        return $v->fresh();
    }

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'email' => 'Pembeli@Example.com',
            'recipient_name' => 'Siti',
            'phone' => '0812 3456 7890',
            'address' => 'Jl. Melati 1, RT 01/02',
            'destination_id' => '31555',
            'destination_label' => 'KEBAYORAN BARU, JAKARTA SELATAN',
            'shipping' => 'jnt|EZ',
            'notes' => 'Bungkus rapi',
            'shipping_cost' => 1, // diabaikan: ongkir selalu dari API
        ];
    }

    public function test_checkout_creates_order_and_holds_stock_with_prototype_totals(): void
    {
        Voucher::create(['code' => 'HUREEYA10', 'type' => 'percent', 'value' => 10]);
        [$a, $b] = [$this->variant(389000), $this->variant(129000)];
        $this->post('/keranjang', ['variant_id' => $a->id, 'qty' => 1]);
        $this->post('/keranjang', ['variant_id' => $b->id, 'qty' => 3]);
        $this->post('/keranjang/voucher', ['code' => 'HUREEYA10']);

        $response = $this->post('/checkout', $this->form());

        $order = Order::sole();
        $response->assertRedirect(route('orders.show', ['order' => $order, 'token' => $order->access_token]));
        $this->assertSame(
            ['pending_payment', 776000, 77600, 18000, 716400, 'HUREEYA10', 1200, 'pembeli@example.com', '6281234567890', 'jnt', 'EZ'],
            [$order->status, $order->subtotal, $order->discount, $order->shipping_cost, $order->total, $order->voucher_code, $order->total_weight_grams, $order->email, $order->phone, $order->courier_code, $order->courier_service],
        );
        $this->assertTrue($order->payment_expires_at->between(now()->addHours(23), now()->addHours(25)));
        $this->assertSame([9, 7], [$a->fresh()->stock, $b->fresh()->stock]);
        $this->assertDatabaseHas('stock_movements', ['product_variant_id' => $b->id, 'qty' => -3, 'reason' => 'sale_web', 'order_id' => $order->id]);
        $this->assertSame([389000, 3 * 129000], $order->items()->orderBy('id')->pluck('line_total')->all());
        Http::assertSent(fn ($r) => str_contains($r->url(), 'domestic-cost') && $r['destination'] === '31555' && $r['weight'] === 2000);

        // Snap: token tersimpan, Σ item_details = gross_amount, expiry 24 jam, metode dibatasi.
        $this->assertSame(['snap-tok', 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-tok'], [$order->midtrans_snap_token, $order->payment_url]);
        Http::assertSent(function ($r) use ($order) {
            if (! str_contains($r->url(), 'snap/v1/transactions')) {
                return false;
            }
            $sum = collect($r['item_details'])->sum(fn ($i) => $i['price'] * $i['quantity']);

            return $r['transaction_details'] === ['order_id' => $order->number, 'gross_amount' => 716400] && $sum === 716400
                && $r['expiry']['duration'] === 1440 && in_array('qris', $r['enabled_payments'], true)
                && str_contains($r['callbacks']['finish'], 'token='.$order->access_token);
        });
    }

    public function test_success_empties_cart_and_reserves_voucher_quota(): void
    {
        $voucher = Voucher::create(['code' => 'HUREEYA10', 'type' => 'percent', 'value' => 10, 'quota' => 1]);
        $this->post('/keranjang', ['variant_id' => $this->variant(100000)->id, 'qty' => 1]);
        $this->post('/keranjang/voucher', ['code' => 'HUREEYA10']);

        $this->post('/checkout', $this->form());

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertNull(\App\Models\Cart::sole()->voucher_code);
        $this->assertSame(1, $voucher->fresh()->used_count);

        Order::sole()->release();
        $this->assertSame(0, $voucher->fresh()->used_count, 'kuota kembali saat order dilepas');
    }

    public function test_voucher_that_lapsed_after_page_load_blocks_checkout(): void
    {
        $voucher = Voucher::create(['code' => 'HUREEYA10', 'type' => 'percent', 'value' => 10, 'quota' => 1]);
        $this->post('/keranjang', ['variant_id' => $this->variant(100000)->id, 'qty' => 1]);
        $this->post('/keranjang/voucher', ['code' => 'HUREEYA10']);
        \Illuminate\Support\Facades\DB::table('vouchers')->update(['used_count' => 1]); // dipakai orang lain

        $this->from('/checkout')->post('/checkout', $this->form())->assertRedirect('/checkout')->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $voucher->fresh()->used_count);
    }

    public function test_snap_failure_cancels_order_and_releases_stock(): void
    {
        $v = $this->variant(100000, 5);
        $this->post('/keranjang', ['variant_id' => $v->id, 'qty' => 2]);
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Access denied']], 401),
            'rajaongkir.komerce.id/*' => Http::response(['meta' => ['status' => 'success'], 'data' => [['name' => 'J&T Express', 'code' => 'jnt', 'service' => 'EZ', 'cost' => 18000, 'etd' => '']]]),
        ]);

        $this->post('/checkout', $this->form())->assertRedirect('/keranjang')->assertSessionHasErrors('qty');

        $this->assertSame('cancelled', Order::sole()->status);
        $this->assertSame(5, $v->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['product_variant_id' => $v->id, 'qty' => 2, 'reason' => 'order_released']);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_insufficient_stock_creates_nothing(): void
    {
        [$a, $b] = [$this->variant(100000, 5), $this->variant(100000, 5)];
        $this->post('/keranjang', ['variant_id' => $a->id, 'qty' => 2]);
        $this->post('/keranjang', ['variant_id' => $b->id, 'qty' => 5]);
        // Stok b terjual di kanal lain tepat saat transaksi berjalan (setelah a sudah ditahan).
        \App\Models\StockMovement::created(function ($m) use ($a, $b) {
            if ($m->product_variant_id === $a->id && $m->reason === 'sale_web') {
                \Illuminate\Support\Facades\DB::table('product_variants')->where('id', $b->id)->update(['stock' => 1]);
            }
        });

        $this->post('/checkout', $this->form())->assertRedirect('/keranjang')
            ->assertSessionHasErrors(['qty' => "Stok {$b->product->name} ({$b->color} / {$b->size}) tidak cukup, tersisa 1."]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseMissing('stock_movements', ['reason' => 'sale_web']);
        $this->assertSame(5, $a->fresh()->stock, 'stok a ikut dikembalikan karena seluruh transaksi batal');
    }

    public function test_service_not_offered_or_api_down(): void
    {
        $this->post('/keranjang', ['variant_id' => $this->variant(100000)->id, 'qty' => 1]);

        $this->post('/checkout', $this->form(['shipping' => 'lion|REGPACK']))->assertSessionHasErrors(['shipping' => 'Layanan kurir ini tidak tersedia lagi. Silakan pilih ulang.']);

        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response('down', 500)]);
        $this->post('/checkout', $this->form(['destination_id' => '999']))->assertSessionHasErrors(['shipping' => 'Ongkir sedang tidak bisa dihitung, coba lagi.']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_validation_and_user_profile_is_remembered(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->post('/keranjang', ['variant_id' => $this->variant(100000)->id, 'qty' => 1]);

        $this->post('/checkout', $this->form(['destination_id' => '', 'shipping' => '']))
            ->assertSessionHasErrors(['destination_id' => 'Pilih kecamatan tujuan dari daftar.', 'shipping' => 'Pilih layanan kurir.']);

        $this->post('/checkout', $this->form());
        $this->assertSame($user->id, Order::sole()->user_id);
        $this->assertSame(['6281234567890', '31555', 'KEBAYORAN BARU, JAKARTA SELATAN'], [$user->fresh()->phone, $user->fresh()->destination_id, $user->fresh()->destination_label]);
    }
}
