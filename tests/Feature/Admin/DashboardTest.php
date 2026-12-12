<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RestockRequest;
use App\Models\Setting;
use App\Models\User;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_operational_numbers(): void
    {
        $admin = tap(User::factory()->create()->forceFill(['role' => 'admin']))->save();
        Setting::create(['key' => 'low_stock_threshold', 'value' => '3']);

        $waiting = Order::factory()->create(['type' => 'reseller_quick', 'status' => 'awaiting_confirmation', 'recipient_name' => 'Siti Mitra']);
        Order::factory()->create(['status' => 'paid', 'paid_at' => now(), 'total' => 150000, 'number' => 'HRY-PAID-0001']);
        Order::factory()->create(['status' => 'completed', 'paid_at' => now()->startOfMonth(), 'total' => 50000]);
        $pending = Order::factory()->create(['status' => 'pending_payment']);
        $pending->items()->create(['product_name' => 'X', 'color' => 'Hitam', 'size' => 'M', 'unit_price' => 1, 'qty' => 4, 'line_total' => 4]);
        User::factory()->create()->forceFill(['role' => 'reseller', 'reseller_status' => 'pending'])->save();

        $low = ProductVariant::factory()->for(Product::factory()->state(['name' => 'Gamis Menipis']))->create();
        Stock::move($low, 2, 'restock');
        $ok = ProductVariant::factory()->for(Product::factory()->state(['name' => 'Gamis Aman']))->create();
        Stock::move($ok, 3, 'restock');
        RestockRequest::create(['product_variant_id' => $low->id, 'phone' => '6281']);
        RestockRequest::create(['product_variant_id' => $low->id, 'phone' => '6282']);

        $res = $this->actingAs($admin)->get('/admin')->assertOk();
        $res->assertSee($waiting->number)->assertSee('Siti Mitra')->assertSee('HRY-PAID-0001')
            ->assertSee('4 pcs stok tertahan')->assertSee('Stok menipis (&lt; 3)', false)
            ->assertSee('Gamis Menipis')->assertDontSee('Gamis Aman')
            ->assertSee('Rp 150.000')->assertSee('Rp 200.000');
        $this->assertSame(1, $res->viewData('resellersPending'));
        $this->assertSame(2, $res->viewData('mostRequested')->first()->total);
    }
}
