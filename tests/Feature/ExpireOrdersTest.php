<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExpireOrdersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => 'SB-Mid-server-test']);
    }

    private function heldOrder(array $attrs): array
    {
        $v = ProductVariant::factory()->for(Product::factory())->create();
        Stock::move($v, 10, 'restock');
        $order = Order::factory()->create($attrs);
        $order->items()->create(['product_variant_id' => $v->id, 'product_name' => 'P', 'color' => 'Hitam', 'size' => 'M', 'unit_price' => 1000, 'qty' => 3, 'line_total' => 3000]);
        Stock::move($v, -3, 'sale_web', $order->id);

        return [$order, $v];
    }

    public function test_releases_overdue_orders_and_keeps_others(): void
    {
        Http::fake([
            '*/v2/HRY-LAMA/status' => Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."]),
            '*/v2/HRY-LUNAS/status' => Http::response(['status_code' => '200', 'transaction_status' => 'settlement', 'payment_type' => 'bca_va', 'transaction_id' => 'tx-9']),
            '*/v2/HRY-PENDING/status' => Http::response(['status_code' => '201', 'transaction_status' => 'pending']),
        ]);
        [$old, $vOld] = $this->heldOrder(['number' => 'HRY-LAMA', 'payment_expires_at' => now()->subMinutes(11)]);
        [$paid, $vPaid] = $this->heldOrder(['number' => 'HRY-LUNAS', 'payment_expires_at' => now()->subHour()]);
        [$stuck, $vStuck] = $this->heldOrder(['number' => 'HRY-PENDING', 'payment_expires_at' => now()->subHour()]);
        [$fresh, $vFresh] = $this->heldOrder(['payment_expires_at' => now()->subMinutes(5)]); // masih dalam toleransi 10 menit

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame(['expired', 'paid', 'expired', 'pending_payment'], [$old->fresh()->status, $paid->fresh()->status, $stuck->fresh()->status, $fresh->fresh()->status]);
        $this->assertSame([10, 7, 10, 7], [$vOld->fresh()->stock, $vPaid->fresh()->stock, $vStuck->fresh()->stock, $vFresh->fresh()->stock]);

        $this->artisan('orders:expire')->assertSuccessful(); // jalan ulang tidak melepas stok lagi
        $this->assertSame(10, $vOld->fresh()->stock);
    }

    public function test_status_api_failure_leaves_order_for_next_run(): void
    {
        Http::fake(['*' => Http::response('error', 500)]);
        [$order, $v] = $this->heldOrder(['payment_expires_at' => now()->subHour()]);

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame('pending_payment', $order->fresh()->status);
        $this->assertSame(7, $v->fresh()->stock);
    }

    public function test_is_scheduled_every_five_minutes(): void
    {
        $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command, 'orders:expire'));

        $this->assertSame('*/5 * * * *', $event?->expression);
    }

    public function test_quick_order_unconfirmed_for_3_days_is_rejected_and_mitra_notified(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $old = Order::factory()->create(['type' => 'reseller_quick', 'status' => 'awaiting_confirmation', 'payment_expires_at' => null, 'created_at' => now()->subDays(3)->subMinute()]);
        $fresh = Order::factory()->create(['type' => 'reseller_quick', 'status' => 'awaiting_confirmation', 'payment_expires_at' => null, 'created_at' => now()->subDays(2)]);

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame('rejected', $old->fresh()->status);
        $this->assertStringContainsString('3 hari', $old->fresh()->rejection_reason);
        $this->assertSame('awaiting_confirmation', $fresh->fresh()->status);
        $this->assertDatabaseCount('stock_movements', 0);
        \Illuminate\Support\Facades\Notification::assertSentOnDemandTimes(\App\Notifications\QuickOrderRejected::class, 1);
        \Illuminate\Support\Facades\Notification::assertSentOnDemand(\App\Notifications\QuickOrderRejected::class,
            fn ($n, $c, $to) => $n->order->is($old) && str_contains($n->toWhatsApp($to), '3 hari'));
    }
}
