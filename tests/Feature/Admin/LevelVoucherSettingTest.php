<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\ResellerLevel;
use App\Models\User;
use App\Models\Voucher;
use App\Support\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LevelVoucherSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create()->forceFill(['role' => 'admin']);
        $admin->save();
        $this->actingAs($admin);
    }

    public function test_level_crud_changes_wholesale_price_and_level_in_use_is_kept(): void
    {
        $this->post('/admin/level-reseller', ['name' => 'Gold', 'discount_percent' => 20])->assertRedirect('/admin/level-reseller');
        $level = ResellerLevel::sole();
        $reseller = tap(User::factory()->create()->forceFill(['role' => 'reseller', 'reseller_status' => 'approved', 'reseller_level_id' => $level->id]))->save();
        $product = Product::factory()->create(['price' => 100000]);
        $this->assertSame(80000, Pricing::unitPrice($product, $reseller));

        $this->put("/admin/level-reseller/{$level->id}", ['name' => 'Gold', 'discount_percent' => 25])->assertSessionHasNoErrors();
        $this->assertSame(75000, Pricing::unitPrice($product, $reseller->fresh()));

        $this->delete("/admin/level-reseller/{$level->id}")->assertSessionHasErrors('level');
        $this->assertModelExists($level);
        $this->post('/admin/level-reseller', ['name' => 'X', 'discount_percent' => 95])->assertSessionHasErrors('discount_percent');
    }

    public function test_voucher_crud_uppercases_code_and_used_voucher_cannot_be_deleted(): void
    {
        $this->post('/admin/voucher', ['code' => ' hemat10 ', 'type' => 'percent', 'value' => 10, 'audience' => 'all', 'is_active' => '1'])->assertRedirect('/admin/voucher');
        $v = Voucher::sole();
        $this->assertSame(['HEMAT10', 0, true], [$v->code, $v->min_subtotal, $v->is_active]);

        $this->post('/admin/voucher', ['code' => 'HEMAT10', 'type' => 'fixed', 'value' => 5000, 'audience' => 'all'])->assertSessionHasErrors('code');
        $this->post('/admin/voucher', ['code' => 'X', 'type' => 'percent', 'value' => 150, 'audience' => 'all'])->assertSessionHasErrors('value');
        $this->post('/admin/voucher', ['code' => 'Y', 'type' => 'fixed', 'value' => 5000, 'audience' => 'all', 'starts_at' => '2026-12-10', 'ends_at' => '2026-12-01'])->assertSessionHasErrors('ends_at');

        $this->put("/admin/voucher/{$v->id}", ['code' => 'HEMAT10', 'type' => 'fixed', 'value' => 20000, 'audience' => 'reseller', 'quota' => 50])->assertSessionHasNoErrors();
        $this->assertSame(['fixed', 20000, 'reseller', 50, false], [$v->fresh()->type, $v->fresh()->value, $v->fresh()->audience, $v->fresh()->quota, $v->fresh()->is_active]);

        Voucher::whereKey($v->id)->increment('used_count');
        $this->delete("/admin/voucher/{$v->id}")->assertSessionHasErrors('voucher');
        $this->get('/admin/voucher')->assertOk()->assertSee('HEMAT10');
    }

    public function test_settings_drive_announcement_admin_whatsapp_and_threshold(): void
    {
        config(['services.whatsapp.admin_phone' => '081100000000']);
        $this->assertSame('081100000000', admin_notifiable()->routes['whatsapp']);

        $this->put('/admin/pengaturan', ['announcement' => 'Gratis ongkir akhir pekan', 'admin_whatsapp' => '0812-9999-8888', 'low_stock_threshold' => 3])->assertSessionHasNoErrors();

        $this->assertSame('6281299998888', admin_notifiable()->routes['whatsapp']);
        $this->assertSame('3', setting('low_stock_threshold'));
        $this->get('/')->assertSee('Gratis ongkir akhir pekan');
        $this->get('/admin/pengaturan')->assertOk()->assertSee('value="081299998888"', false);

        $this->put('/admin/pengaturan', ['announcement' => '', 'admin_whatsapp' => '12', 'low_stock_threshold' => 3])->assertSessionHasErrors('admin_whatsapp');
        $this->put('/admin/pengaturan', ['announcement' => '', 'admin_whatsapp' => '', 'low_stock_threshold' => 3])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Koleksi terbaru Hureeya Hijab telah tersedia');
        $this->assertSame('081100000000', admin_notifiable()->routes['whatsapp']);
    }
}
