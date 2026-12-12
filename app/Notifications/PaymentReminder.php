<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Channels\WhatsAppChannel;

/** WA saja: pengingat ±3 jam sebelum batas bayar (design §3.5). */
class PaymentReminder extends ShopNotification
{
    public function __construct(public Order $order)
    {
        parent::__construct();
    }

    public function via(object $notifiable): array
    {
        return [WhatsAppChannel::class];
    }

    public function toWhatsApp(object $notifiable): string
    {
        $o = $this->order;

        return "Halo {$o->recipient_name}, pesanan {$o->number} (".rupiah($o->total).") belum dibayar.\n"
            ."Batas pembayaran {$o->payment_expires_at->timezone('Asia/Jakarta')->format('d/m H:i')} WIB, setelah itu pesanan dibatalkan otomatis.\n"
            .'Bayar di sini: '.($o->payment_url ?: $o->trackingUrl());
    }
}
