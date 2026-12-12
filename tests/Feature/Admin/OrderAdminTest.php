<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\OrderShipped;
use App\Notifications\QuickOrderConfirmed;
use App\Notifications\QuickOrderRejected;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrderAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    /** Jawaban Midtrans Status API untuk test batal. */
    private array $status = ['status_code' => '404'];

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['services.rajaongkir.key' => 'k', 'shop.shipping_origin_id' => '17473', 'cache.default' => 'array', 'services.midtrans.server_key' => 'SB-Mid-server-test']);
        Http::fake([
            'rajaongkir.komerce.id/*' => fn (Request $r) => Http::response(['meta' => ['status' => 'success'], 'data' => [
                ['name' => 'J&T Express', 'code' => 'jnt', 'service' => 'EZ', 'cost' => 15000 * ($r['weight'] / 1000), 'etd' => '2-3 day'],
            ]]),
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-tok', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-tok'], 201),
            'api.sandbox.midtrans.com/*/status' => fn () => Http::response($this->status),
            'api.sandbox.midtrans.com/*/expire' => Http::response(['status_code' => '407']),
        ]);
        $this->admin = User::factory()->create()->forceFill(['role' => 'admin']);
        $this->admin->save();
        $this->actingAs($this->admin);
    }

    private function variant(int $stock, string $name = 'Gamis Aira'): ProductVariant
    {
        $v = ProductVariant::factory()->for(Product::factory()->state(['name' => $name, 'weight_grams' => 500]))->create();
        Stock::move($v, $stock, 'restock');

        return $v;
    }

    /** Order mitra menunggu konfirmasi: 2 baris (3 × 80rb, 2 × 80rb). */
    private function quickOrder(ProductVariant $a, ProductVariant $b): Order
    {
        $o = Order::factory()->create(['type' => 'reseller_quick', 'status' => 'awaiting_confirmation', 'payment_expires_at' => null, 'midtrans_snap_token' => null, 'payment_url' => null,
            'created_at' => now()->subDays(2), 'subtotal' => 400000, 'shipping_cost' => 45000, 'total' => 445000, 'total_weight_grams' => 2500]);
        foreach ([[$a, 3], [$b, 2]] as [$v, $qty]) {
            $o->items()->create(['product_variant_id' => $v->id, 'product_name' => $v->product->name, 'color' => $v->color, 'size' => $v->size, 'unit_price' => 80000, 'qty' => $qty, 'line_total' => 80000 * $qty]);
        }

        return $o;
    }

    public function test_index_filters_by_type_and_status(): void
    {
        $quick = $this->quickOrder($this->variant(5), $this->variant(5));
        $retail = Order::factory()->create(['status' => 'paid']);

        $this->get('/admin/pesanan?jenis=reseller_quick')->assertOk()->assertSee($quick->number)->assertDontSee($retail->number);
        $this->get('/admin/pesanan?status=paid')->assertOk()->assertSee($retail->number)->assertDontSee($quick->number);
        $this->get("/admin/pesanan/{$quick->id}")->assertOk()->assertSee('Konfirmasi &amp; kirim link bayar', false)->assertSee('Chat WA');
    }

    public function test_confirm_holds_stock_creates_payment_url_and_notifies_mitra(): void
    {
        [$a, $b] = [$this->variant(10), $this->variant(1, 'Pashmina')];
        $order = $this->quickOrder($a, $b);
        $removed = $order->items()->where('product_variant_id', $b->id)->sole();

        // Admin mengubah qty: baris B (lebih stok) dihapus, A jadi 4.
        $this->post("/admin/pesanan/{$order->id}/konfirmasi", ['qty' => [$order->items()->where('product_variant_id', $a->id)->value('id') => 4, $removed->id => 0]])
            ->assertSessionHasNoErrors()->assertSessionHas('status');

        $order->refresh();
        $this->assertSame(['pending_payment', 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-tok', $this->admin->id], [$order->status, $order->payment_url, $order->confirmed_by]);
        $this->assertSame([320000, 2000, 30000, 350000], [$order->subtotal, $order->total_weight_grams, $order->shipping_cost, $order->total]);
        $this->assertEqualsWithDelta(now()->addDay()->timestamp, $order->payment_expires_at->timestamp, 5);
        $this->assertSame([6, 1], [$a->fresh()->stock, $b->fresh()->stock]);
        $this->assertModelMissing($removed);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/snap/v1/transactions') && $r['transaction_details']['gross_amount'] === 350000
            && $r['expiry']['duration'] === 1440);
        Notification::assertSentOnDemand(QuickOrderConfirmed::class, fn ($n, $c, $to) => $to->routes['whatsapp'] === $order->phone
            && str_contains($n->toWhatsApp($to), $order->payment_url) && str_contains($n->toWhatsApp($to), 'Rp 350.000'));
    }

    public function test_confirm_fails_entirely_when_stock_is_short(): void
    {
        [$a, $b] = [$this->variant(10), $this->variant(1, 'Pashmina')];
        $order = $this->quickOrder($a, $b);

        $this->post("/admin/pesanan/{$order->id}/konfirmasi")->assertSessionHasErrors(['order' => "Stok Pashmina {$b->color}/{$b->size} tidak cukup (tersisa 1). Sesuaikan jumlah dulu."]);

        $this->assertSame('awaiting_confirmation', $order->fresh()->status);
        $this->assertSame([10, 1], [$a->fresh()->stock, $b->fresh()->stock]);
        $this->assertDatabaseMissing('stock_movements', ['order_id' => $order->id]);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'snap'));
        Notification::assertNothingSent();
    }

    public function test_save_items_recalculates_and_reject_notifies(): void
    {
        $order = $this->quickOrder($this->variant(5), $this->variant(5));
        $item = $order->items()->first();

        $this->patch("/admin/pesanan/{$order->id}/barang", ['qty' => [$item->id => 1]])->assertSessionHasNoErrors();
        $this->assertSame([240000, 30000, 270000], [$order->fresh()->subtotal, $order->fresh()->shipping_cost, $order->fresh()->total]);
        $this->assertSame('awaiting_confirmation', $order->fresh()->status);

        $this->post("/admin/pesanan/{$order->id}/tolak", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/admin/pesanan/{$order->id}/tolak", ['reason' => 'Stok habis'])->assertSessionHasNoErrors();
        $this->assertSame(['rejected', 'Stok habis'], [$order->fresh()->status, $order->fresh()->rejection_reason]);
        Notification::assertSentOnDemand(QuickOrderRejected::class);
        $this->post("/admin/pesanan/{$order->id}/konfirmasi")->assertStatus(409);
    }

    public function test_cancel_pending_order_expires_midtrans_and_releases_stock(): void
    {
        $v = $this->variant(5);
        $order = Order::factory()->create();
        $order->items()->create(['product_variant_id' => $v->id, 'product_name' => 'X', 'color' => 'H', 'size' => 'M', 'unit_price' => 1, 'qty' => 2, 'line_total' => 2]);
        Stock::move($v, -2, 'sale_web', $order->id);

        $this->post("/admin/pesanan/{$order->id}/batal")->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $v->fresh()->stock);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), "/v2/{$order->number}/expire"));
    }

    public function test_cancel_is_refused_when_midtrans_says_paid(): void
    {
        $order = Order::factory()->create();
        $this->status = ['status_code' => '200', 'transaction_status' => 'settlement', 'payment_type' => 'qris', 'transaction_id' => 't'];

        $this->post("/admin/pesanan/{$order->id}/batal")->assertSessionHasErrors('order');

        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_ship_requires_tracking_number_and_notifies(): void
    {
        $order = Order::factory()->create(['status' => 'paid', 'paid_at' => now()]);

        $this->patch("/admin/pesanan/{$order->id}/status", ['status' => 'shipped'])->assertSessionHasErrors('tracking_number');
        $this->patch("/admin/pesanan/{$order->id}/status", ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->patch("/admin/pesanan/{$order->id}/status", ['status' => 'shipped', 'tracking_number' => 'JT123'])->assertSessionHasNoErrors();

        $this->assertSame(['shipped', 'JT123'], [$order->fresh()->status, $order->fresh()->tracking_number]);
        Notification::assertSentOnDemand(OrderShipped::class, fn ($n) => str_contains($n->toWhatsApp(new \stdClass), 'JT123'));
        $this->patch("/admin/pesanan/{$order->id}/status", ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('completed', $order->fresh()->status);
    }
}
