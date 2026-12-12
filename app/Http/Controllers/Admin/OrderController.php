<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InsufficientStock;
use App\Exceptions\ShippingUnavailable;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\OrderShipped;
use App\Notifications\QuickOrderConfirmed;
use App\Notifications\QuickOrderRejected;
use App\Support\Midtrans;
use App\Support\PaymentStatus;
use App\Support\ShippingRates;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** FR-35, FR-44: daftar & detail pesanan, konfirmasi/tolak order mitra, batal, ubah status, resi. */
class OrderController extends Controller
{
    /** Status berikutnya yang boleh dipilih admin dari form "Ubah status". */
    public const NEXT = [
        'paid' => ['processing', 'shipped', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['completed'],
    ];

    public function index(Request $request)
    {
        $orders = Order::withSum('items', 'qty')
            ->when($request->query('jenis'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('status'), fn ($q, $s) => $s === 'paid' ? $q->whereIn('status', ['paid', 'processing']) : $q->where('status', $s))
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('number', 'like', "%{$s}%")->orWhere('recipient_name', 'like', "%{$s}%")))
            ->latest()->paginate(20);

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order->load('items.variant.product', 'user.resellerLevel')]);
    }

    /** Simpan perubahan qty order mitra (0 = hapus baris), lalu hitung ulang subtotal & ongkir. */
    public function updateItems(Request $request, Order $order)
    {
        abort_unless($order->status === 'awaiting_confirmation', 409);
        try {
            $this->applyQty($request, $order);
        } catch (ShippingUnavailable) {
            return back()->withErrors(['order' => 'Ongkir sedang tidak bisa dihitung, coba lagi.']);
        }

        return back()->with('status', 'Perubahan disimpan, total dan ongkir dihitung ulang.');
    }

    /** Konfirmasi order mitra: tahan stok, buat link Snap 24 jam, kirim ke mitra (design §3.8). */
    public function confirm(Request $request, Order $order)
    {
        abort_unless($order->status === 'awaiting_confirmation', 409);
        try {
            $this->applyQty($request, $order);
        } catch (ShippingUnavailable) {
            return back()->withErrors(['order' => 'Ongkir sedang tidak bisa dihitung, coba lagi.']);
        }

        try {
            DB::transaction(function () use ($order, $request) {
                $locked = Order::whereKey($order->id)->lockForUpdate()->first();
                abort_unless($locked->status === 'awaiting_confirmation', 409);
                foreach ($order->items()->with('variant')->get() as $item) {
                    Stock::move($item->variant, -$item->qty, 'sale_web', $order->id, user: $request->user());
                }
                $order->update([
                    'status' => 'pending_payment',
                    'confirmed_at' => now(),
                    'confirmed_by' => $request->user()->id,
                    'payment_expires_at' => now()->addHours(config('shop.payment_expiry_hours')),
                ]);
            });
        } catch (InsufficientStock $e) {
            $v = $e->variant;

            return back()->withErrors(['order' => "Stok {$v->product->name} {$v->color}/{$v->size} tidak cukup (tersisa {$e->available}). Sesuaikan jumlah dulu."]);
        }

        try {
            $snap = Midtrans::createSnap(CheckoutController::snapPayload($order->fresh('items')));
        } catch (RuntimeException $e) {
            report($e);
            // Snap gagal: kembalikan ke menunggu konfirmasi dan lepas stoknya, admin bisa mencoba lagi.
            DB::transaction(function () use ($order) {
                $order->release();
                $order->update(['status' => 'awaiting_confirmation', 'confirmed_at' => null, 'confirmed_by' => null, 'payment_expires_at' => null]);
            });

            return back()->withErrors(['order' => 'Link pembayaran gagal dibuat (Midtrans). Stok dilepas lagi, silakan coba sebentar lagi.']);
        }

        $order->update(['midtrans_snap_token' => $snap['token'], 'payment_url' => $snap['redirect_url']]);
        $order->customer()->notify(new QuickOrderConfirmed($order));

        return back()->with('status', 'Order dikonfirmasi. Link bayar dikirim ke mitra.');
    }

    public function reject(Request $request, Order $order)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], ['reason.required' => 'Isi alasan penolakan.']);
        $done = Order::whereKey($order->id)->where('status', 'awaiting_confirmation')->update(['status' => 'rejected', 'rejection_reason' => $data['reason']]);
        abort_unless($done, 409);
        $order->refresh()->customer()->notify(new QuickOrderRejected($order));

        return back()->with('status', 'Order ditolak dan mitra sudah dikabari.');
    }

    /** Batalkan order menunggu bayar: hentikan transaksi di Midtrans dulu, lalu lepas stok. */
    public function cancel(Order $order)
    {
        abort_unless($order->status === 'pending_payment', 409);
        try {
            $tx = $order->midtrans_snap_token ? Midtrans::status($order->number) : null;
            if ($tx && PaymentStatus::apply($order, $tx) === 'paid') {
                return back()->withErrors(['order' => 'Order ini ternyata sudah dibayar, jadi tidak dibatalkan.']);
            }
            $order->midtrans_snap_token && Midtrans::expire($order->number);
        } catch (RuntimeException $e) {
            report($e);

            return back()->withErrors(['order' => 'Midtrans tidak bisa dihubungi, order belum dibatalkan. Coba lagi.']);
        }

        PaymentStatus::apply($order, ['transaction_status' => 'cancel']);

        return back()->with('status', 'Order dibatalkan dan stok dikembalikan.');
    }

    /** Ubah status setelah dibayar. Dikirim wajib dengan resi → notifikasi OrderShipped. */
    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(self::NEXT[$order->status] ?? [])],
            'tracking_number' => ['required_if:status,shipped', 'nullable', 'string', 'max:50'],
        ], ['tracking_number.required_if' => 'Isi nomor resi untuk status Dikirim.', 'status.in' => 'Perubahan status ini tidak diizinkan.']);

        $order->update(['status' => $data['status']] + ($data['status'] === 'shipped' ? ['tracking_number' => $data['tracking_number']] : []));
        if ($data['status'] === 'shipped') {
            $order->customer()->notify(new OrderShipped($order));
        }

        $note = $data['status'] === 'cancelled' ? ' Stok tidak kembali otomatis: catat lewat Barang Masuk (Retur) jika barang kembali.' : '';

        return back()->with('status', 'Status diubah menjadi '.$order->statusLabel().'.'.$note);
    }

    /** Terapkan qty dari form (jika ada), hitung ulang subtotal, berat, dan ongkir dari API. */
    private function applyQty(Request $request, Order $order): void
    {
        $data = $request->validate(['qty' => ['nullable', 'array'], 'qty.*' => ['integer', 'min:0', 'max:9999']]);
        $items = $order->items()->with('variant.product')->get();
        foreach ($data['qty'] ?? [] as $id => $qty) {
            $item = $items->firstWhere('id', (int) $id);
            if ($item && (int) $qty === 0) {
                $item->delete();
            } elseif ($item) {
                $item->update(['qty' => (int) $qty, 'line_total' => $item->unit_price * (int) $qty]);
            }
        }
        $items = $order->items()->with('variant.product')->get();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['order' => 'Order harus berisi minimal satu barang. Tolak order jika semua dibatalkan.']);
        }
        if ($items->contains(fn ($i) => ! $i->variant)) {
            throw ValidationException::withMessages(['order' => 'Ada varian yang sudah dihapus dari katalog. Ubah jumlahnya menjadi 0.']);
        }

        $weight = $items->sum(fn ($i) => ($i->variant?->product->weight_grams ?? 0) * $i->qty);
        $rate = ShippingRates::pick($order->destination_id, max(1, $weight), "{$order->courier_code}|{$order->courier_service}")
            ?? throw ValidationException::withMessages(['order' => "Layanan {$order->courier_name} {$order->courier_service} tidak tersedia lagi ke tujuan ini."]);
        $subtotal = (int) $items->sum('line_total');
        $order->update(['subtotal' => $subtotal, 'total_weight_grams' => $weight, 'shipping_cost' => $rate['cost'], 'total' => $subtotal - $order->discount + $rate['cost']]);
    }
}
