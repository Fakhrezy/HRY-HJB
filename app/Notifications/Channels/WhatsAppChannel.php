<?php

namespace App\Notifications\Channels;

use App\Support\Phone;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Kirim WA lewat Fonnte (design §3.5). Notifikasi menyediakan toWhatsApp($notifiable): string.
 * Gagal → exception, supaya queue me-retry ($tries) lalu masuk failed_jobs tanpa memengaruhi order.
 */
class WhatsAppChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $phone = $notifiable->routeNotificationFor('whatsapp', $notification);
        if (! $phone) {
            return;
        }

        $message = $notification->toWhatsApp($notifiable);
        $token = config('services.whatsapp.token');
        if (! $token) {
            Log::info('WA tidak dikirim (WHATSAPP_TOKEN kosong)', ['to' => Phone::normalize($phone), 'message' => $message]);

            return;
        }

        $response = Http::asForm()->withHeaders(['Authorization' => $token])->timeout(15)
            ->post(config('services.whatsapp.url'), ['target' => Phone::normalize($phone), 'message' => $message]);

        // Fonnte menjawab HTTP 200 dengan status false jika gagal (token salah, kuota habis, nomor tidak valid).
        if ($response->failed() || $response->json('status') !== true) {
            throw new RuntimeException('Gagal mengirim WA: '.($response->json('reason') ?? $response->status()));
        }
    }
}
