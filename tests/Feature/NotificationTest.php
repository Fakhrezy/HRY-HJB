<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ResellerLevel;
use App\Models\User;
use App\Notifications\BackInStock;
use App\Notifications\Channels\WhatsAppChannel;
use App\Notifications\OrderPaid;
use App\Notifications\OrderShipped;
use App\Notifications\PaymentReminder;
use App\Notifications\ResellerApproved;
use App\Notifications\ResellerRegistered;
use App\Notifications\ResellerRejected;
use App\Support\PaymentStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.admin_email' => 'admin@toko.test', 'services.whatsapp.admin_phone' => '081100000000']);
        Notification::fake();
    }

    public function test_reseller_registration_notifies_applicant_and_admin(): void
    {
        $this->post('/daftar-reseller', [
            'name' => 'Siti Mitra', 'email' => 'siti@example.com', 'phone' => '081234567890', 'address' => 'Jl. Melati 1',
            'password' => 'password', 'password_confirmation' => 'password', 'terms' => '1',
        ]);

        $user = User::sole();
        Notification::assertSentTo($user, ResellerRegistered::class, fn ($n, $channels) => ! $n->toAdmin
            && $channels === ['mail', WhatsAppChannel::class]);
        Notification::assertSentOnDemand(ResellerRegistered::class, fn ($n, $c, AnonymousNotifiable $to) => $n->toAdmin
            && $to->routes === ['mail' => 'admin@toko.test', 'whatsapp' => '081100000000']
            && str_contains($n->toWhatsApp($to), 'Siti Mitra'));
    }

    public function test_paid_order_notifies_customer_and_admin(): void
    {
        $order = Order::factory()->create(['email' => 'beli@example.com', 'phone' => '6285711112222']);

        PaymentStatus::apply($order, ['transaction_status' => 'settlement']);

        Notification::assertSentOnDemand(OrderPaid::class, fn ($n, $c, $to) => ! $n->toAdmin
            && $to->routes === ['mail' => 'beli@example.com', 'whatsapp' => '6285711112222']);
        Notification::assertSentOnDemand(OrderPaid::class, fn ($n, $c, $to) => $n->toAdmin && $to->routes['mail'] === 'admin@toko.test');
        Notification::assertSentOnDemandTimes(OrderPaid::class, 2);

        PaymentStatus::apply($order, ['transaction_status' => 'settlement']); // notifikasi ulang: tidak dikirim lagi
        Notification::assertSentOnDemandTimes(OrderPaid::class, 2);
    }

    public function test_all_notifications_are_queued_and_render(): void
    {
        $order = Order::factory()->create(['tracking_number' => 'JT0001']);
        $user = User::factory()->create(['phone' => '6281234567890']);
        $user->resellerLevel()->associate(ResellerLevel::create(['name' => 'Gold', 'discount_percent' => 10]));
        $variant = ProductVariant::factory()->for(Product::factory()->state(['name' => 'Pashmina Silk']))->create(['color' => 'Taupe', 'size' => 'All size']);

        $cases = [
            [new ResellerRegistered($user), 'pendaftaran reseller'],
            [new ResellerRegistered($user, true), 'Reseller baru'],
            [new ResellerApproved($user), 'level Gold'],
            [new ResellerRejected($user, 'Data belum lengkap'), 'Data belum lengkap'],
            [new OrderPaid($order), $order->trackingUrl()],
            [new OrderPaid($order, true), $order->number],
            [new OrderPaid($order, true), "Alamat: {$order->address}, {$order->destination_label}"],
            [new OrderShipped($order), 'JT0001'],
            [new PaymentReminder($order), $order->payment_url],
            [new BackInStock($variant), 'Pashmina Silk Taupe/All size'],
            [new \App\Notifications\QuickOrderRejected($order->forceFill(['rejection_reason' => 'Stok habis'])), 'Alasan: Stok habis'],
        ];

        foreach ($cases as [$n, $expected]) {
            $this->assertInstanceOf(ShouldQueue::class, $n);
            $this->assertSame(3, $n->tries);
            $this->assertStringContainsString($expected, $n->toWhatsApp($user), $n::class);
            if (in_array('mail', $n->via($user), true)) {
                $html = (string) $n->toMail($user)->render();
                $this->assertStringContainsString('#fafaf7', $html, 'tema Hureeya');
                $this->assertStringContainsString('Salam', $html, 'teks bahasa Indonesia');
            }
        }
    }
}
