<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;

/** Order Cepat masuk (design §3.8): admin menerima daftar rapi + link, mitra menerima "sedang dicek". */
class QuickOrderSubmitted extends ShopNotification
{
    public function __construct(public Order $order, public bool $toAdmin = false)
    {
        parent::__construct();
    }

    /** Baris pesanan + total, sama untuk WA dan email admin. */
    private function summary(): array
    {
        $o = $this->order->loadMissing('items', 'user.resellerLevel');
        $level = $o->user?->resellerLevel?->name;

        return [
            "🧾 Order Mitra {$o->number}",
            'Mitra: '.($o->user?->name ?? $o->recipient_name).($level ? " ({$level})" : '').' · 0'.substr($o->phone, 2),
            "Alamat: {$o->address}, {$o->destination_label}",
            ...$o->items->map(fn ($i) => "- {$i->product_name} · {$i->color} · {$i->size} × {$i->qty}"),
            "Total {$o->items->sum('qty')} pcs · ".rupiah($o->subtotal)." + ongkir {$o->courier_name} {$o->courier_service} ".rupiah($o->shipping_cost),
        ];
    }

    private function adminUrl(): string
    {
        return url('/admin/pesanan/'.$this->order->id);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order;
        if ($this->toAdmin) {
            $mail = (new MailMessage)->subject("Order mitra baru: {$o->number}");
            foreach ($this->summary() as $line) {
                $mail->line($line);
            }

            return $mail->action('Cek & konfirmasi', $this->adminUrl());
        }

        return (new MailMessage)->subject("Pesanan {$o->number} diterima")
            ->greeting("Halo {$o->recipient_name},")
            ->line("Pesanan **{$o->number}** ({$o->items()->sum('qty')} pcs) sudah kami terima dan sedang dicek admin.")
            ->line('Setelah dikonfirmasi, link pembayaran (berlaku 24 jam) kami kirim lewat WhatsApp dan email.')
            ->action('Lihat pesanan', $o->trackingUrl());
    }

    public function toWhatsApp(object $notifiable): string
    {
        $o = $this->order;

        return $this->toAdmin
            ? implode("\n", [...$this->summary(), 'Cek & konfirmasi: '.$this->adminUrl()])
            : "Halo {$o->recipient_name}, pesanan {$o->number} sudah kami terima dan sedang dicek admin. Link pembayaran kami kirim setelah dikonfirmasi. 🙏\n".$o->trackingUrl();
    }
}
