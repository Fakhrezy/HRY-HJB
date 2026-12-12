<?php

namespace Tests\Feature\Admin;

use App\Models\ResellerLevel;
use App\Models\User;
use App\Notifications\ResellerApproved;
use App\Notifications\ResellerRejected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ResellerAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $admin = User::factory()->create()->forceFill(['role' => 'admin']);
        $admin->save();
        $this->actingAs($admin);
    }

    private function reseller(string $status, string $name): User
    {
        return tap(User::factory()->create(['name' => $name])->forceFill(['role' => 'reseller', 'reseller_status' => $status]))->save();
    }

    public function test_tabs_list_by_status(): void
    {
        $this->reseller('pending', 'Siti Pending');
        $this->reseller('approved', 'Rina Disetujui');

        $this->get('/admin/reseller')->assertOk()->assertSee('Siti Pending')->assertDontSee('Rina Disetujui');
        $this->get('/admin/reseller?status=approved')->assertOk()->assertSee('Rina Disetujui')->assertDontSee('Siti Pending');
    }

    public function test_approve_with_level_then_change_level(): void
    {
        [$silver, $gold] = [ResellerLevel::create(['name' => 'Silver', 'discount_percent' => 10]), ResellerLevel::create(['name' => 'Gold', 'discount_percent' => 20])];
        $r = $this->reseller('pending', 'Siti');

        $this->post("/admin/reseller/{$r->id}/setujui")->assertSessionHasErrors('reseller_level_id');
        $this->post("/admin/reseller/{$r->id}/setujui", ['reseller_level_id' => $silver->id])->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame(['approved', $silver->id], [$r->reseller_status, $r->reseller_level_id]);
        $this->assertNotNull($r->approved_at);
        Notification::assertSentTo($r, ResellerApproved::class);

        $this->post("/admin/reseller/{$r->id}/setujui", ['reseller_level_id' => $gold->id]);
        $this->assertSame($gold->id, $r->fresh()->reseller_level_id);
        Notification::assertSentToTimes($r, ResellerApproved::class, 1); // ubah level tidak mengirim ulang
    }

    public function test_reject_notifies_with_reason_and_non_reseller_is_404(): void
    {
        $r = $this->reseller('pending', 'Siti');

        $this->post("/admin/reseller/{$r->id}/tolak", ['reason' => 'Alamat tidak lengkap'])->assertSessionHasNoErrors();

        $this->assertSame('rejected', $r->fresh()->reseller_status);
        Notification::assertSentTo($r, ResellerRejected::class, fn ($n) => $n->reason === 'Alamat tidak lengkap');
        $this->post('/admin/reseller/'.User::factory()->create()->id.'/setujui', ['reseller_level_id' => 1])->assertNotFound();
    }
}
