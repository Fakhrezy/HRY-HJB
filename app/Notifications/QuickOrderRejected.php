<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;

class QuickOrderRejected extends ShopNotification
{
    public function __construct(public Order $order)
    {
        parent::__construct();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order;

        return (new MailMessage)->subject("Pesanan {$o->number} tidak diproses")
            ->greeting("Halo {$o->recipient_name},")
            ->line("Mohon maaf, pesanan **{$o->number}** tidak bisa kami proses.")
            ->line('Alasan: '.$o->rejection_reason)
            ->action('Order lagi', route('quick-order.create'));
    }

    public function toWhatsApp(object $notifiable): string
    {
        $o = $this->order;

        return "Halo {$o->recipient_name}, mohon maaf pesanan {$o->number} tidak bisa kami proses.\nAlasan: {$o->rejection_reason}";
    }
}
