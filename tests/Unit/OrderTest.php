<?php

namespace Tests\Unit;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_number_format_and_can_pay(): void
    {
        $this->assertMatchesRegularExpression('/^HRY-'.now()->format('Ymd').'-[A-Z0-9]{4}$/', Order::newNumber());

        $order = new Order(['status' => 'pending_payment', 'payment_expires_at' => now()->addHour(), 'midtrans_snap_token' => 'tok']);
        $this->assertTrue($order->canPay());
        $this->assertFalse($order->fill(['payment_expires_at' => now()->subMinute()])->canPay());
        $this->assertFalse($order->fill(['status' => 'paid', 'payment_expires_at' => now()->addHour()])->canPay());
    }
}
