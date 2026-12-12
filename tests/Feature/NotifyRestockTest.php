<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RestockRequest;
use App\Notifications\BackInStock;
use App\Support\PaymentStatus;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class NotifyRestockTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_requester_is_notified_once_per_request(): void
    {
        Notification::fake();
        $v = ProductVariant::factory()->for(Product::factory())->create();
        $other = ProductVariant::factory()->for($v->product)->create();
        foreach (['6281111111111', '6282222222222'] as $phone) {
            RestockRequest::create(['product_variant_id' => $v->id, 'phone' => $phone]);
        }
        RestockRequest::create(['product_variant_id' => $other->id, 'phone' => '6283333333333']);

        Stock::move($v, 5, 'restock');    // queue sync: job langsung jalan
        Stock::move($v, -5, 'sale_web');
        Stock::move($v, 5, 'restock');    // restock kedua: permintaan lama sudah dikabari

        Notification::assertSentOnDemandTimes(BackInStock::class, 2);
        Notification::assertSentOnDemand(BackInStock::class, fn ($n, $c, $to) => $to->routes['whatsapp'] === '6281111111111');
        $this->assertSame(0, RestockRequest::where('product_variant_id', $v->id)->whereNull('notified_at')->count());
        $this->assertNull(RestockRequest::where('product_variant_id', $other->id)->value('notified_at'));
    }

    public function test_released_stock_from_expired_order_also_notifies(): void
    {
        Notification::fake();
        $v = ProductVariant::factory()->for(Product::factory())->create();
        Stock::move($v, 1, 'restock');
        $order = Order::factory()->create();
        $order->items()->create(['product_variant_id' => $v->id, 'product_name' => 'X', 'color' => 'Hitam', 'size' => 'M', 'unit_price' => 1, 'qty' => 1, 'line_total' => 1]);
        Stock::move($v, -1, 'sale_web', $order->id);
        RestockRequest::create(['product_variant_id' => $v->id, 'phone' => '6281111111111']);

        PaymentStatus::apply($order, ['transaction_status' => 'expire']);

        Notification::assertSentOnDemandTimes(BackInStock::class, 1);
    }

    public function test_inactive_product_is_not_announced(): void
    {
        Notification::fake();
        $v = ProductVariant::factory()->for(Product::factory()->state(['is_active' => false]))->create();
        RestockRequest::create(['product_variant_id' => $v->id, 'phone' => '6281111111111']);

        Stock::move($v, 5, 'restock');

        Notification::assertNothingSent();
        $this->assertNull(RestockRequest::value('notified_at'));
    }

    public function test_rolled_back_restock_sends_nothing(): void
    {
        Notification::fake();
        $v = ProductVariant::factory()->for(Product::factory())->create();
        RestockRequest::create(['product_variant_id' => $v->id, 'phone' => '6281111111111']);

        try {
            DB::transaction(function () use ($v) {
                Stock::move($v, 2, 'restock');
                throw new RuntimeException('batal');
            });
        } catch (RuntimeException) {
        }

        Notification::assertNothingSent();
        $this->assertSame(0, $v->fresh()->stock);
    }
}
