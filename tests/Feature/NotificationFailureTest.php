<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** FR-41: WA gagal tidak menggagalkan order; job dicoba 3 kali lalu masuk failed_jobs. */
class NotificationFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_whatsapp_500_does_not_fail_paid_order(): void
    {
        config([
            'queue.default' => 'database', // seperti produksi
            'services.midtrans.server_key' => 'SB-Mid-server-test',
            'services.whatsapp.token' => 'tok',
            'services.whatsapp.admin_phone' => null,
            'app.admin_email' => null,
        ]);
        $variant = ProductVariant::factory()->for(Product::factory())->create();
        Stock::move($variant, 5, 'restock');
        $order = Order::factory()->create(['total' => 129000]);
        $order->items()->create(['product_variant_id' => $variant->id, 'product_name' => 'Pashmina', 'color' => 'Hitam', 'size' => 'All size', 'unit_price' => 111000, 'qty' => 1, 'line_total' => 111000]);
        Stock::move($variant, -1, 'sale_web', $order->id);

        $n = ['order_id' => $order->number, 'status_code' => '200', 'gross_amount' => '129000.00', 'transaction_status' => 'settlement', 'payment_type' => 'qris', 'transaction_id' => 'tx-1'];
        $n['signature_key'] = hash('sha512', $n['order_id'].'200'.'129000.00'.'SB-Mid-server-test');
        Http::fake(['api.fonnte.com/*' => Http::response('down', 500), '*' => Http::response($n)]);

        $this->postJson('/midtrans/notification', $n)->assertOk()->assertJson(['status' => 'paid']);

        for ($i = 0; $i < 3; $i++) {
            $this->artisan('queue:work', ['--stop-when-empty' => true]);
            $this->travel(10)->minutes(); // lewati backoff
        }

        Http::assertSentCount(1 + 3); // Status API + 3 percobaan WA
        $this->assertSame(1, DB::table('failed_jobs')->count());
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(4, $variant->fresh()->stock);
    }
}
