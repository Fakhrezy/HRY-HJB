<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Notifications\PaymentReminder;
use Illuminate\Console\Command;

/** Pengingat WA ±3 jam sebelum batas bayar, sekali per order (design §3.5). */
class RemindPayment extends Command
{
    protected $signature = 'orders:remind-payment';

    protected $description = 'Kirim pengingat WA untuk order yang batas bayarnya tinggal ±3 jam';

    public function handle(): void
    {
        $orders = Order::where('status', 'pending_payment')->whereNull('payment_reminded_at')
            ->whereBetween('payment_expires_at', [now(), now()->addHours(3)])->get();

        foreach ($orders as $order) {
            // Tandai dulu secara atomik: jadwal yang tumpang tindih tidak mengirim dua kali.
            if (Order::whereKey($order->id)->whereNull('payment_reminded_at')->update(['payment_reminded_at' => now()])) {
                $order->customer()->notify(new PaymentReminder($order));
                $this->line($order->number);
            }
        }
    }
}
