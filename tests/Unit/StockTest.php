<?php

namespace Tests\Unit;

use App\Exceptions\InsufficientStock;
use App\Models\ProductVariant;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    public function test_move_updates_stock_and_records_stock_after(): void
    {
        $v = ProductVariant::factory()->create();

        Stock::move($v, 10, 'restock');
        $m = Stock::move($v, -3, 'sale_offline');

        $this->assertSame(7, $v->fresh()->stock);
        $this->assertSame(7, $v->stock);
        $this->assertSame(7, $m->stock_after);
        $this->assertSame([10, 7], \App\Models\StockMovement::where('product_variant_id', $v->id)->orderBy('id')->pluck('stock_after')->all());
    }

    public function test_stock_cannot_go_negative(): void
    {
        $v = ProductVariant::factory()->create();
        Stock::move($v, 2, 'restock');

        try {
            Stock::move($v, -3, 'sale_web');
            $this->fail('InsufficientStock tidak dilempar');
        } catch (InsufficientStock $e) {
            $this->assertSame(2, $e->available);
        }

        $this->assertSame(2, $v->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_opname_records_difference(): void
    {
        $v = ProductVariant::factory()->create();
        Stock::move($v, 10, 'restock');

        $m = Stock::opname($v, 8, 'hitung fisik');

        $this->assertSame(-2, $m->qty);
        $this->assertSame(8, $m->stock_after);
        $this->assertSame('opname', $m->reason);
        $this->assertSame(8, $v->fresh()->stock);
    }

    public function test_unknown_reason_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Stock::move(ProductVariant::factory()->create(), 1, 'hilang');
    }

    public function test_restock_from_zero_dispatches_notify_restock_once(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        $v = ProductVariant::factory()->create();

        Stock::move($v, 5, 'restock');   // 0 → 5: picu
        Stock::move($v, 3, 'restock');   // 5 → 8: tidak
        Stock::move($v, -3, 'sale_web'); // 8 → 5: tidak

        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\NotifyRestock::class, 1);
    }
}
