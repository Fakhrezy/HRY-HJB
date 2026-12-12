<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_needs_correct_token(): void
    {
        $order = Order::factory()->create();

        $this->get("/pesanan/{$order->number}")->assertNotFound();
        $this->get("/pesanan/{$order->number}?token=salah")->assertNotFound();
        $this->get("/pesanan/{$order->number}?token[]=x")->assertNotFound();
        $this->get("/pesanan/{$order->number}?token={$order->access_token}")->assertOk()
            ->assertSee($order->number)->assertSee('Menunggu pembayaran')->assertSee('Bayar sekarang')->assertSee($order->payment_url, false);
    }

    public function test_owner_without_token_and_other_user_denied(): void
    {
        $owner = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->get("/pesanan/{$order->number}")->assertOk();
        $this->actingAs(User::factory()->create())->get("/pesanan/{$order->number}")->assertNotFound();
    }

    public function test_pay_button_hidden_after_expiry_or_paid(): void
    {
        $expired = Order::factory()->create(['payment_expires_at' => now()->subMinute()]);
        $paid = Order::factory()->create(['status' => 'paid']);

        $this->get("/pesanan/{$expired->number}?token={$expired->access_token}")->assertDontSee('Bayar sekarang')->assertSee('Batas pembayaran sudah lewat');
        $this->get("/pesanan/{$paid->number}?token={$paid->access_token}")->assertDontSee('Bayar sekarang')->assertSee('Dibayar');
    }
}
