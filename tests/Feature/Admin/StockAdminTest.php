<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create()->forceFill(['role' => 'admin']);
        $this->admin->save();
        $this->actingAs($this->admin);
    }

    private function variant(int $stock, string $name = 'Pashmina'): ProductVariant
    {
        $v = ProductVariant::factory()->for(Product::factory()->state(['name' => $name]))->create();
        $stock && Stock::move($v, $stock, 'restock');

        return $v;
    }

    public function test_barang_masuk_multi_row_in_one_batch_by_admin(): void
    {
        [$a, $b] = [$this->variant(0), $this->variant(2)];

        $this->get('/admin/stok/masuk')->assertOk()->assertSee('Barang Masuk');
        $this->post('/admin/stok/masuk', ['reason' => 'restock', 'note' => 'Kiriman konveksi', 'rows' => [
            ['variant_id' => $a->id, 'qty' => 10], ['variant_id' => $b->id, 'qty' => 5],
        ]])->assertRedirect('/admin/stok/riwayat');

        $this->assertSame([10, 7], [$a->fresh()->stock, $b->fresh()->stock]);
        $moves = StockMovement::where('note', 'Kiriman konveksi')->get();
        $this->assertCount(2, $moves);
        $this->assertCount(1, $moves->pluck('batch')->unique());
        $this->assertTrue($moves->every(fn ($m) => $m->user_id === $this->admin->id && $m->reason === 'restock'));
    }

    public function test_barang_keluar_fails_entirely_when_one_row_lacks_stock(): void
    {
        [$a, $b] = [$this->variant(10), $this->variant(1, 'Gamis Aira')];
        $before = StockMovement::count();

        $this->post('/admin/stok/keluar', ['reason' => 'sale_shopee', 'rows' => [
            ['variant_id' => $a->id, 'qty' => 3], ['variant_id' => $b->id, 'qty' => 2],
        ]])->assertSessionHasErrors(['rows' => "Stok Gamis Aira {$b->color}/{$b->size} tidak cukup (tersisa 1). Tidak ada yang dicatat."]);

        $this->assertSame([10, 1], [$a->fresh()->stock, $b->fresh()->stock]);
        $this->assertSame($before, StockMovement::count());

        $this->post('/admin/stok/keluar', ['reason' => 'sale_shopee', 'rows' => [['variant_id' => $a->id, 'qty' => 3]]])->assertSessionHasNoErrors();
        $this->assertSame(7, $a->fresh()->stock);
        $this->post('/admin/stok/keluar', ['reason' => 'restock', 'rows' => [['variant_id' => $a->id, 'qty' => 1]]])->assertSessionHasErrors('reason');
    }

    public function test_opname_records_difference_only_for_filled_rows(): void
    {
        [$a, $b, $c] = [$this->variant(10), $this->variant(5), $this->variant(3)];

        $this->get('/admin/stok/opname')->assertOk();
        $this->post('/admin/stok/opname', ['count' => [$a->id => 8, $b->id => 5, $c->id => '']])
            ->assertSessionHas('status', 'Stock opname disimpan: 1 varian berubah, 1 sesuai.');

        $this->assertSame([8, 5, 3], [$a->fresh()->stock, $b->fresh()->stock, $c->fresh()->stock]);
        $this->assertDatabaseHas('stock_movements', ['product_variant_id' => $a->id, 'qty' => -2, 'reason' => 'opname', 'stock_after' => 8]);
        $this->post('/admin/stok/opname', ['count' => [$a->id => '']])->assertSessionHasErrors('count');
    }

    public function test_stock_list_and_history_filters(): void
    {
        $low = $this->variant(2, 'Gamis Menipis');
        $this->variant(50, 'Gamis Aman');

        $this->get('/admin/stok?menipis=1')->assertOk()->assertSee('Gamis Menipis')->assertDontSee('Gamis Aman');
        $this->get("/admin/stok/riwayat?varian={$low->id}")->assertOk()->assertSee('Gamis Menipis')->assertSee('Barang masuk / restock');
        $this->get('/admin/stok/riwayat?alasan=opname')->assertOk()->assertSee('Belum ada pergerakan stok.');
    }
}
