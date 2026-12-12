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
}
