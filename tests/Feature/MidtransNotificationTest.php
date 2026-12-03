<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransNotificationTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $variant;

    /** Jawaban Midtrans Status API (sumber status resmi). */
    private ?array $statusTx = null;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => 'SB-Mid-server-test']);
        Http::fake(fn () => Http::response($this->statusTx ?? ['status_code' => '404']));
    }

    /** Order pending dengan 2 pcs yang stoknya sudah ditahan (10 → 8). */
    private function order(): Order
    {
        $this->variant = ProductVariant::factory()->for(Product::factory())->create();
        Stock::move($this->variant, 10, 'restock');
        $order = Order::factory()->create(['total' => 276000]);
        $order->items()->create(['product_variant_id' => $this->variant->id, 'product_name' => 'Pashmina', 'color' => 'Hitam', 'size' => 'All size', 'unit_price' => 129000, 'qty' => 2, 'line_total' => 258000]);
        Stock::move($this->variant, -2, 'sale_web', $order->id);

        return $order;
    }

    /** $statusApi: jawaban Status API; default membenarkan isi notifikasi. */
    private function notify(Order $order, string $status, array $extra = [], ?string $signature = null, ?array $statusApi = null)
    {
        $n = $extra + ['order_id' => $order->number, 'status_code' => '200', 'gross_amount' => '276000.00', 'transaction_status' => $status, 'payment_type' => 'qris', 'transaction_id' => 'tx-1', 'fraud_status' => 'accept'];
        $n['signature_key'] = $signature ?? hash('sha512', $n['order_id'].$n['status_code'].$n['gross_amount'].'SB-Mid-server-test');
        $this->statusTx = $statusApi ?? $n;

        return $this->postJson('/midtrans/notification', $n);
    }

    public function test_wrong_signature_is_403_and_changes_nothing(): void
    {
        $order = $this->order();

        $this->notify($order, 'settlement', signature: 'palsu')->assertForbidden();
        $this->postJson('/midtrans/notification', ['order_id' => ['x']])->assertForbidden();

        $this->assertSame('pending_payment', $order->fresh()->status);
    }

    public function test_settlement_marks_paid_without_touching_stock(): void
    {
        $order = $this->order();

        $this->notify($order, 'settlement')->assertOk()->assertJson(['status' => 'paid']);

        $order->refresh();
        $this->assertSame(['paid', 'qris', 'tx-1'], [$order->status, $order->payment_type, $order->midtrans_transaction_id]);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(8, $this->variant->fresh()->stock);
        $this->assertSame(2, $this->variant->product->fresh()->sold_count);
    }

    public function test_expire_releases_stock_once_even_if_notified_twice(): void
    {
        $order = $this->order();

        $this->notify($order, 'expire', ['status_code' => '407'])->assertOk()->assertJson(['status' => 'expired']);
        $this->notify($order, 'expire', ['status_code' => '407'])->assertOk()->assertJson(['status' => 'expired']);
        $this->notify($order, 'settlement')->assertJson(['status' => 'expired']); // status final tidak berubah lagi

        $this->assertSame(10, $this->variant->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 3); // restock, sale_web, satu order_released
    }

    public function test_cancel_and_deny_release_stock_pending_does_nothing(): void
    {
        $order = $this->order();
        $this->notify($order, 'pending', ['status_code' => '201'])->assertJson(['status' => 'pending_payment']);
        $this->assertSame(8, $this->variant->fresh()->stock);

        $this->notify($order, 'deny', ['status_code' => '202'])->assertJson(['status' => 'cancelled']);
        $this->assertSame(10, $this->variant->fresh()->stock);
    }

    public function test_amount_mismatch_and_unknown_order(): void
    {
        $order = $this->order();

        $this->notify($order, 'settlement', ['gross_amount' => '1000.00'])->assertStatus(422);
        $this->assertSame('pending_payment', $order->fresh()->status);

        $this->notify(new Order(['number' => 'HRY-TIDAK-ADA']), 'settlement')->assertNotFound();
    }

    public function test_forged_status_in_signed_body_is_ignored(): void
    {
        $order = $this->order();
        // Notifikasi asli "pending" (status_code 201 bertanda tangan), transaction_status diubah jadi settlement.
        $real = ['order_id' => $order->number, 'status_code' => '201', 'gross_amount' => '276000.00', 'transaction_status' => 'pending'];

        $this->notify($order, 'settlement', ['status_code' => '201'], statusApi: $real)->assertJson(['status' => 'pending_payment']);
        $this->assertSame('pending_payment', $order->fresh()->status);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), "/v2/{$order->number}/status"));
    }

    public function test_empty_server_key_rejects_everything(): void
    {
        $order = $this->order();
        config(['services.midtrans.server_key' => '']);
        $n = ['order_id' => $order->number, 'status_code' => '200', 'gross_amount' => '276000.00', 'transaction_status' => 'settlement'];
        $n['signature_key'] = hash('sha512', $n['order_id'].$n['status_code'].$n['gross_amount']);

        $this->postJson('/midtrans/notification', $n)->assertForbidden();
    }

    public function test_status_api_down_asks_midtrans_to_retry(): void
    {
        $order = $this->order();
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response('error', 500)]);

        $this->notify($order, 'settlement')->assertStatus(503);
        $this->assertSame('pending_payment', $order->fresh()->status);
    }

    public function test_capture_with_challenge_is_not_paid(): void
    {
        $order = $this->order();

        $this->notify($order, 'capture', ['fraud_status' => 'challenge'])->assertJson(['status' => 'pending_payment']);
    }
}
