<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Midtrans;
use App\Support\PaymentStatus;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Webhook Midtrans (FR-23). Signature hanya membuktikan notifikasi berasal dari Midtrans; transaction_status
 * tidak ikut ditandatangani, jadi status resmi selalu diambil ulang dari Status API.
 */
class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request)
    {
        $n = $request->all();
        abort_unless(Midtrans::validSignature($n), 403);

        $order = Order::where('number', $n['order_id'])->first();
        if (! $order) {
            return response()->json(['message' => 'order tidak dikenal'], 404);
        }

        try {
            $tx = Midtrans::status($order->number);
        } catch (RuntimeException $e) {
            report($e);

            return response()->json(['message' => 'status belum bisa dicek'], 503); // Midtrans akan mengirim ulang
        }
        if (! $tx) {
            return response()->json(['status' => $order->status]);
        }

        // Nominal yang dibayar harus sama dengan total order.
        if ((int) round((float) ($tx['gross_amount'] ?? 0)) !== $order->total) {
            report(new RuntimeException("Midtrans gross_amount {$tx['gross_amount']} ≠ total {$order->total} untuk {$order->number}"));

            return response()->json(['message' => 'nominal tidak cocok'], 422);
        }

        return response()->json(['status' => PaymentStatus::apply($order, $tx)]);
    }
}
