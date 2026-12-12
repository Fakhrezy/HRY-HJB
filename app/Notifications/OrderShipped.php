<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;

class OrderShipped extends ShopNotification
{
    public function __construct(public Order $order)
    {
        parent::__construct();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order;

        return (new MailMessage)->subject("Pesanan dikirim — {$o->number}")
            ->greeting("Halo {$o->recipient_name},")
            ->line("Pesanan **{$o->number}** sudah dikirim dengan {$o->courier_name}.")
            ->line("Nomor resi: **{$o->tracking_number}**")
            ->action('Lacak pesanan', $o->trackingUrl());
    }

    public function toWhatsApp(object $notifiable): string
    {
        $o = $this->order;

        return "Halo {$o->recipient_name}, pesanan {$o->number} sudah dikirim 📦\nKurir: {$o->courier_name}\nNo. resi: {$o->tracking_number}\nLacak: ".$o->trackingUrl();
    }
}
