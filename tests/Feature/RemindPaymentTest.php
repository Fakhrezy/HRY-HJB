<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Notifications\PaymentReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RemindPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_reminds_once_only_orders_expiring_within_3_hours(): void
    {
        Notification::fake();
        $due = Order::factory()->create(['payment_expires_at' => now()->addHours(2)]);
        Order::factory()->create(['payment_expires_at' => now()->addHours(5)]);          // belum waktunya
        Order::factory()->create(['payment_expires_at' => now()->subMinute()]);          // sudah lewat
        Order::factory()->create(['payment_expires_at' => now()->addHour(), 'status' => 'paid']);

        $this->artisan('orders:remind-payment')->assertSuccessful();
        $this->artisan('orders:remind-payment')->assertSuccessful();

        Notification::assertSentOnDemandTimes(PaymentReminder::class, 1);
        Notification::assertSentOnDemand(PaymentReminder::class, fn ($n, $c, $to) => $n->order->is($due) && $to->routes['whatsapp'] === $due->phone);
        $this->assertNotNull($due->fresh()->payment_reminded_at);
    }

    public function test_reminder_and_queue_worker_are_scheduled(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('php artisan orders:remind-payment')
            ->expectsOutputToContain('php artisan queue:work --stop-when-empty');
    }
}
