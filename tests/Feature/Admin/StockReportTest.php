<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RestockRequest;
use App\Models\User;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create()->forceFill(['role' => 'admin']);
        $admin->save();
        $this->actingAs($admin);
    }

    public function test_recap_sums_outgoing_per_channel_in_period(): void
    {
        $v = ProductVariant::factory()->for(Product::factory())->create();
        Stock::move($v, 100, 'restock');
        Stock::move($v, -5, 'sale_web');
        Stock::move($v, 2, 'order_released');
        Stock::move($v, -4, 'sale_shopee');
        Stock::move($v, -1, 'damaged');
        $this->travel(-2)->months();
        Stock::move($v, -9, 'sale_shopee'); // di luar periode
        $this->travelBack();

        $res = $this->get('/admin/stok/rekap')->assertOk();
        $rows = $res->viewData('rows');
        $this->assertSame(3, $rows['Website (bersih)']);
        $this->assertSame(4, $rows['Penjualan Shopee']);
        $this->assertSame(1, $rows['Rusak / hilang']);
        $this->assertSame(8, array_sum($rows));

        $from = now()->subMonths(3)->toDateString();
        $this->assertSame(13, $this->get("/admin/stok/rekap?dari={$from}")->viewData('rows')['Penjualan Shopee']);
    }

    public function test_restock_requests_sorted_by_demand(): void
    {
        $few = ProductVariant::factory()->for(Product::factory()->state(['name' => 'Sedikit Peminat']))->create();
        $many = ProductVariant::factory()->for(Product::factory()->state(['name' => 'Banyak Peminat']))->create();
        RestockRequest::create(['product_variant_id' => $few->id, 'phone' => '1']);
        foreach (['1', '2', '3'] as $p) {
            RestockRequest::create(['product_variant_id' => $many->id, 'phone' => $p]);
        }
        RestockRequest::create(['product_variant_id' => $many->id, 'phone' => '9', 'notified_at' => now()]);

        $this->get('/admin/permintaan-restock')->assertOk()->assertSeeInOrder(['Banyak Peminat', '3', 'Sedikit Peminat', '1']);
    }
}
