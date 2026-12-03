<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Midtrans;
use App\Support\PaymentStatus;
use Illuminate\Http\Request;

/** Webhook Midtrans (FR-23). Satu-satunya sumber status bayar; redirect finish hanya tampilan. */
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

        // gross_amount ikut ditandatangani; tetap dicocokkan agar nominal yang dibayar sama dengan order.
        if ((int) round((float) $n['gross_amount']) !== $order->total) {
            report(new \RuntimeException("Midtrans gross_amount {$n['gross_amount']} ≠ total {$order->total} untuk {$order->number}"));

            return response()->json(['message' => 'nominal tidak cocok'], 422);
        }

        return response()->json(['status' => PaymentStatus::apply($order, $n)]);
    }
}
