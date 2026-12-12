<?php

namespace App\Notifications;

use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Dasar semua notifikasi toko (design §3.5): email + WA, di-queue, dikirim setelah transaksi DB commit.
 * Gagal 3 kali → failed_jobs, order tidak terpengaruh (FR-41).
 */
abstract class ShopNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct()
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail', WhatsAppChannel::class];
    }

    abstract public function toWhatsApp(object $notifiable): string;
}
