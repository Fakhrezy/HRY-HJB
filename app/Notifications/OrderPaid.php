<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;

class OrderPaid extends ShopNotification
{
    public function __construct(public Order $order, public bool $toAdmin = false)
    {
        parent::__construct();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order;
        if ($this->toAdmin) {
            return (new MailMessage)->subject("Pesanan dibayar: {$o->number}")
                ->line("{$o->recipient_name} · {$o->phone}")
                ->line('Total '.rupiah($o->total)." · {$o->courier_name}")
                ->line('Siap diproses dan dikirim.');
        }

        return (new MailMessage)->subject("Pembayaran diterima — {$o->number}")
            ->greeting("Halo {$o->recipient_name},")
            ->line("Pembayaran pesanan **{$o->number}** sebesar **".rupiah($o->total).'** sudah kami terima. Pesanan segera kami kemas.')
            ->action('Lacak pesanan', $o->trackingUrl());
    }

    public function toWhatsApp(object $notifiable): string
    {
        $o = $this->order;

        return $this->toAdmin
            ? "💰 Pesanan dibayar: {$o->number}\n{$o->recipient_name} · {$o->phone}\nAlamat: {$o->address}, {$o->destination_label}\nTotal ".rupiah($o->total)." · {$o->courier_name}"
            : "Halo {$o->recipient_name}, pembayaran pesanan {$o->number} sebesar ".rupiah($o->total)." sudah kami terima. Terima kasih! 🙏\nLacak pesanan: ".$o->trackingUrl();
    }
}
