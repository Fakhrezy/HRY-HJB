<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Notifications\QuickOrderRejected;
use App\Support\Midtrans;
use App\Support\PaymentStatus;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Cadangan webhook (design §3.3 langkah 6): order pending_payment yang lewat batas bayar + 10 menit
 * dicek ke Midtrans Status API, lalu ditandai paid atau expired (stok dilepas).
 */
class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Tandai order yang lewat batas bayar sebagai expired (atau paid jika ternyata lunas), tolak order mitra yang tak dikonfirmasi 3 hari';

    public function handle(): void
    {
        $this->rejectUnconfirmed();

        $orders = Order::where('status', 'pending_payment')->where('payment_expires_at', '<', now()->subMinutes(10))->get();

        foreach ($orders as $order) {
            try {
                // null = pembeli tidak pernah memilih metode bayar, jadi Midtrans tidak mengenal order ini.
                $tx = Midtrans::status($order->number) ?? ['transaction_status' => 'expire'];
            } catch (RuntimeException $e) {
                report($e);
                $this->warn("{$order->number}: Status API gagal, dicoba lagi di jadwal berikutnya.");

                continue;
            }

            $status = PaymentStatus::apply($order, $tx);
            // Lewat batas Midtrans tapi masih "pending": tidak mungkin dibayar lagi, jadi lepas stoknya.
            if ($status === 'pending_payment') {
                $status = PaymentStatus::apply($order, ['transaction_status' => 'expire']);
            }
            $this->line("{$order->number}: {$status}");
        }
    }

    /** Order mitra yang tidak diproses admin dalam 3 hari otomatis ditolak (FR-43). Stok tidak disentuh: belum ditahan. */
    private function rejectUnconfirmed(): void
    {
        $orders = Order::where('status', 'awaiting_confirmation')->where('created_at', '<', now()->subDays(3))->get();

        foreach ($orders as $order) {
            $reason = 'Tidak terkonfirmasi admin dalam 3 hari. Silakan kirim ulang pesanan.';
            // Bersyarat: jika admin baru saja mengonfirmasi, order tidak ikut ditolak.
            if (Order::whereKey($order->id)->where('status', 'awaiting_confirmation')->update(['status' => 'rejected', 'rejection_reason' => $reason])) {
                $order->customer()->notify(new QuickOrderRejected($order->fresh()));
                $this->line("{$order->number}: rejected");
            }
        }
    }
}
