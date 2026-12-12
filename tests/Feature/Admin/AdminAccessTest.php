<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /** Semua rute GET /admin/* tanpa parameter, dari daftar rute (ikut bertambah tiap fitur admin). */
    private function adminUrls(): array
    {
        return collect(Route::getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'admin') && in_array('GET', $r->methods()) && ! str_contains($r->uri(), '{'))
            ->map(fn ($r) => '/'.$r->uri())->values()->all();
    }

    public function test_every_admin_route_requires_admin(): void
    {
        $this->assertNotEmpty($this->adminUrls());
        foreach (Route::getRoutes() as $r) {
            if (str_starts_with($r->uri(), 'admin')) {
                $this->assertContains('can:admin', $r->gatherMiddleware(), $r->uri());
            }
        }

        $customer = User::factory()->create();
        $reseller = User::factory()->create()->forceFill(['role' => 'reseller', 'reseller_status' => 'approved']);
        $reseller->save();
        foreach ($this->adminUrls() as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }
        foreach ([$customer, $reseller] as $user) {
            foreach ($this->adminUrls() as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }
    }

    public function test_admin_sees_layout(): void
    {
        $admin = User::factory()->create()->forceFill(['role' => 'admin']);
        $admin->save();

        foreach ($this->adminUrls() as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertSee('Menu admin');
        }
    }

    public function test_admin_lands_on_dashboard_after_login(): void
    {
        $admin = User::factory()->create()->forceFill(['role' => 'admin']);
        $admin->save();

        $this->post('/masuk', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin');
    }

    public function test_non_admin_cannot_mutate_anything(): void
    {
        $customer = User::factory()->create();
        $variant = \App\Models\ProductVariant::factory()->create();
        \App\Support\Stock::move($variant, 5, 'restock');
        $order = \App\Models\Order::factory()->create(['type' => 'reseller_quick', 'status' => 'awaiting_confirmation']);
        $reseller = User::factory()->create()->forceFill(['role' => 'reseller', 'reseller_status' => 'pending']);
        $reseller->save();

        $this->actingAs($customer);
        $this->post('/admin/stok/keluar', ['reason' => 'sale_shopee', 'rows' => [['variant_id' => $variant->id, 'qty' => 1]]])->assertForbidden();
        $this->post("/admin/pesanan/{$order->id}/konfirmasi")->assertForbidden();
        $this->post("/admin/pesanan/{$order->id}/tolak", ['reason' => 'x'])->assertForbidden();
        $this->post("/admin/reseller/{$reseller->id}/setujui", ['reseller_level_id' => 1])->assertForbidden();
        $this->put('/admin/pengaturan', ['low_stock_threshold' => 1])->assertForbidden();
        $this->post('/admin/brand', ['name' => 'X'])->assertForbidden();

        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame('awaiting_confirmation', $order->fresh()->status);
        $this->assertSame('pending', $reseller->fresh()->reseller_status);
        $this->assertDatabaseCount('settings', 0);
        $this->assertDatabaseMissing('brands', ['name' => 'X']);
    }
}
