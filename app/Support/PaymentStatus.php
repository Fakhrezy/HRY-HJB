<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Product;
use App\Notifications\OrderPaid;
use Illuminate\Support\Facades\DB;

/**
 * Terapkan status transaksi Midtrans ke order (webhook & orders:expire), design §3.3 langkah 4.
 * Idempoten: order dikunci, dan hanya order pending_payment yang diubah, jadi stok tidak dilepas dua kali.
 */
class PaymentStatus
{
    /** @return string status order setelah diproses */
    public static function apply(Order $order, array $tx): string
    {
        return DB::transaction(function () use ($order, $tx) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $status = $tx['transaction_status'] ?? null;
            $paid = $status === 'settlement' || ($status === 'capture' && ($tx['fraud_status'] ?? null) === 'accept');

            if ($order->status !== 'pending_payment') {
                // ponytail: uang masuk untuk order yang sudah batal/kedaluwarsa hanya dilaporkan; refund diproses manual.
                if ($paid && in_array($order->status, ['cancelled', 'expired'], true)) {
                    report(new \RuntimeException("Pembayaran masuk untuk order {$order->number} yang berstatus {$order->status}: cek dan refund manual."));
                }

                return $order->status;
            }

            if ($paid) {
                // Stok tidak diubah: sudah ditahan saat checkout. Kuota voucher juga sudah dipesan.
                $order->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'payment_type' => $tx['payment_type'] ?? null,
                    'midtrans_transaction_id' => $tx['transaction_id'] ?? null,
                ]);
                foreach ($order->items()->with('variant')->get() as $item) {
                    if ($item->variant) {
                        Product::whereKey($item->variant->product_id)->increment('sold_count', $item->qty);
                    }
                }
                $order->customer()->notify(new OrderPaid($order));
                admin_notifiable()->notify(new OrderPaid($order, toAdmin: true));
            } elseif (in_array($status, ['expire', 'cancel', 'deny'], true)) {
                $order->update(['status' => $status === 'expire' ? 'expired' : 'cancelled']);
                $order->release();
            }

            return $order->status;
        });
    }
}
