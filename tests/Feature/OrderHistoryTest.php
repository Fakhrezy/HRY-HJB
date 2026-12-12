<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_only_own_orders_with_status_and_pay_button(): void
    {
        $user = User::factory()->create();
        $waiting = Order::factory()->for($user)->create(['type' => 'reseller_quick', 'status' => 'awaiting_confirmation', 'payment_expires_at' => null, 'midtrans_snap_token' => null, 'payment_url' => null]);
        $unpaid = Order::factory()->for($user)->create(['payment_url' => 'https://pay.test/snap-123']);
        $other = Order::factory()->create();

        $this->get('/pesanan')->assertRedirect('/masuk');
        $this->actingAs($user)->get('/pesanan')->assertOk()
            ->assertSee($waiting->number)->assertSee('Menunggu konfirmasi')->assertSee('Order Cepat')
            ->assertSee($unpaid->number)->assertSee('Menunggu pembayaran')->assertSee('https://pay.test/snap-123')
            ->assertDontSee($other->number);
    }

    public function test_header_links_to_history_for_logged_in_users_and_guest_tracking_still_works(): void
    {
        $order = Order::factory()->create();

        $this->get('/')->assertDontSee(route('orders.index').'"', false);
        $this->get($order->trackingUrl())->assertOk()->assertSee($order->number);
        $this->get(route('orders.show', $order))->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/')->assertSee('href="'.route('orders.index').'"', false);
    }
}
