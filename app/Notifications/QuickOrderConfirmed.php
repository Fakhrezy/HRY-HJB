<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;

/** Order mitra dikonfirmasi: total + link bayar Midtrans 24 jam (design §3.5). */
class QuickOrderConfirmed extends ShopNotification
{
    public function __construct(public Order $order)
    {
        parent::__construct();
    }

    private function deadline(): string
    {
        return $this->order->payment_expires_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order;

        return (new MailMessage)->subject("Pesanan {$o->number} dikonfirmasi — silakan bayar")
            ->greeting("Halo {$o->recipient_name},")
            ->line("Pesanan **{$o->number}** sudah dikonfirmasi admin. Total **".rupiah($o->total).'** (termasuk ongkir '.rupiah($o->shipping_cost).').')
            ->line('Stok sudah kami simpan. Selesaikan pembayaran sebelum **'.$this->deadline().'**.')
            ->action('Bayar sekarang', $o->payment_url);
    }

    public function toWhatsApp(object $notifiable): string
    {
        $o = $this->order;

        return "Halo {$o->recipient_name}, pesanan {$o->number} sudah dikonfirmasi ✅\nTotal ".rupiah($o->total).' (termasuk ongkir '.rupiah($o->shipping_cost).")\n"
            ."Bayar sebelum {$this->deadline()}:\n{$o->payment_url}";
    }
}
