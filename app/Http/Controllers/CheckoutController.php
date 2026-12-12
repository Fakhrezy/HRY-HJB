<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStock;
use App\Exceptions\ShippingUnavailable;
use App\Models\Order;
use App\Models\Voucher;
use Illuminate\Validation\ValidationException;
use App\Support\CartTotals;
use App\Support\Midtrans;
use App\Support\Phone;
use App\Support\ShippingRates;
use App\Support\ShoppingCart;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CheckoutController extends Controller
{
    /** Alamat + tujuan + layanan kurir; dipakai juga oleh Order Cepat. */
    public const SHIPPING_RULES = [
        'recipient_name' => ['required', 'string', 'max:255'],
        'phone' => ['required', Phone::RULE],
        'address' => ['required', 'string', 'max:1000'],
        'destination_id' => ['required', 'digits_between:1,10'],
        'destination_label' => ['required', 'string', 'max:255'],
        'shipping' => ['required', 'string', 'regex:/^[a-z]+\|[A-Za-z0-9 _\-]+$/'],
        'notes' => ['nullable', 'string', 'max:500'],
    ];

    public const SHIPPING_MESSAGES = [
        'destination_id.required' => 'Pilih kecamatan tujuan dari daftar.',
        'shipping.required' => 'Pilih layanan kurir.',
    ];

    public function create(Request $request)
    {
        $summary = ShoppingCart::summary(ShoppingCart::get());
        if (! $summary->canCheckout) {
            return redirect()->route('cart.index');
        }

        return view('checkout.create', (array) $summary + ['user' => $request->user()]);
    }

    public function store(Request $request)
    {
        $request->merge(['phone' => Phone::clean($request->phone)]);
        $data = $request->validate(['email' => ['required', 'email', 'max:255']] + self::SHIPPING_RULES, self::SHIPPING_MESSAGES);

        $summary = ShoppingCart::summary(ShoppingCart::get());
        if (! $summary->canCheckout) {
            return redirect()->route('cart.index')->withErrors(['qty' => 'Ada item yang stoknya berubah. Periksa keranjang Anda.']);
        }

        // Jangan membuat order dengan total berbeda dari yang dilihat pembeli: voucher yang gugur harus dihapus dulu.
        if ($summary->voucherProblem) {
            return back()->withInput()->withErrors(['checkout' => "Voucher {$summary->voucherCode} tidak bisa dipakai: {$summary->voucherProblem} Hapus voucher di keranjang untuk melanjutkan."]);
        }

        // Ongkir dari browser tidak dipercaya: minta ulang ke API untuk layanan yang dipilih (FR-21, FR-22).
        try {
            $rate = ShippingRates::pick($data['destination_id'], $summary->weight, $data['shipping']);
        } catch (ShippingUnavailable $e) {
            report($e);

            return back()->withInput()->withErrors(['shipping' => 'Ongkir sedang tidak bisa dihitung, coba lagi.']);
        }
        if (! $rate) {
            return back()->withInput()->withErrors(['shipping' => 'Layanan kurir ini tidak tersedia lagi. Silakan pilih ulang.']);
        }

        $totals = CartTotals::calculate($summary->totals->subtotal, $summary->voucher, $rate['cost']);

        try {
            $order = DB::transaction(fn () => $this->createOrder($request, $data, $summary, $rate, $totals));
        } catch (InsufficientStock $e) {
            $v = $e->variant;

            return redirect()->route('cart.index')->withErrors(['qty' => "Stok {$v->product->name} ({$v->color} / {$v->size}) tidak cukup, tersisa {$e->available}."]);
        }

        try {
            $snap = Midtrans::createSnap(self::snapPayload($order));
        } catch (RuntimeException $e) {
            report($e);
            // Snap gagal: order dibatalkan dan stok dilepas, keranjang tetap utuh agar pembeli bisa mencoba lagi.
            DB::transaction(function () use ($order) {
                $order->update(['status' => 'cancelled']);
                $order->release();
            });

            return redirect()->route('cart.index')->withErrors(['qty' => 'Pembayaran sedang tidak bisa diproses. Silakan coba lagi sebentar lagi.']);
        }
        $order->update(['midtrans_snap_token' => $snap['token'], 'payment_url' => $snap['redirect_url']]);

        // Keranjang dikosongkan begitu order siap dibayar, agar satu keranjang tidak menahan stok berkali-kali.
        ShoppingCart::clear();

        // Prefill checkout berikutnya (design: alamat & tujuan terakhir disimpan di users).
        $request->user()?->update([
            'phone' => $order->phone,
            'address' => $order->address,
            'destination_id' => $order->destination_id,
            'destination_label' => $order->destination_label,
        ]);

        return redirect($order->trackingUrl());
    }

    /** Payload Snap: Σ item_details wajib sama dengan gross_amount (ongkir & diskon jadi baris sendiri). */
    public static function snapPayload(Order $order): array
    {
        $items = $order->items->map(fn ($i) => [
            'id' => (string) ($i->product_variant_id ?? $i->id),
            'price' => $i->unit_price,
            'quantity' => $i->qty,
            'name' => Str::limit("{$i->product_name} {$i->color} {$i->size}", 50, ''),
        ])->all();
        $items[] = ['id' => 'ONGKIR', 'price' => $order->shipping_cost, 'quantity' => 1, 'name' => Str::limit("Ongkir {$order->courier_name} {$order->courier_service}", 50, '')];
        if ($order->discount) {
            $items[] = ['id' => 'VOUCHER', 'price' => -$order->discount, 'quantity' => 1, 'name' => "Voucher {$order->voucher_code}"];
        }

        return [
            'transaction_details' => ['order_id' => $order->number, 'gross_amount' => $order->total],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => $order->recipient_name,
                'email' => $order->email,
                'phone' => $order->phone,
            ],
            'enabled_payments' => ['bca_va', 'bni_va', 'bri_va', 'permata_va', 'other_va', 'qris', 'shopeepay'],
            // Order mitra: batas bayar dihitung sejak dikonfirmasi admin, bukan sejak dikirim.
            'expiry' => [
                'start_time' => ($order->confirmed_at ?? $order->created_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => (int) ($order->confirmed_at ?? $order->created_at)->diffInMinutes($order->payment_expires_at),
            ],
            'callbacks' => ['finish' => $order->trackingUrl()],
        ];
    }

    /** Order pending_payment + tahan stok. Satu varian kurang → seluruh transaksi batal (FR-24). */
    private function createOrder(Request $request, array $data, object $summary, array $rate, CartTotals $totals): Order
    {
        $order = Order::create([
            'number' => Order::newNumber(),
            'user_id' => $request->user()?->id,
            'email' => strtolower($data['email']),
            'access_token' => Str::random(32),
            'type' => 'retail',
            'recipient_name' => $data['recipient_name'],
            'phone' => Phone::normalize($data['phone']),
            'address' => $data['address'],
            'destination_id' => (string) (int) $data['destination_id'],
            'destination_label' => $data['destination_label'],
            'total_weight_grams' => $summary->weight,
            'courier_code' => $rate['courier'],
            'courier_service' => $rate['service'],
            'courier_name' => $rate['name'],
            'shipping_cost' => $totals->shipping,
            'shipping_etd' => $rate['etd'],
            'subtotal' => $totals->subtotal,
            'discount' => $totals->discount,
            'total' => $totals->total,
            'voucher_code' => $summary->voucher?->code,
            'notes' => $data['notes'] ?? null,
            'status' => 'pending_payment',
            'payment_expires_at' => now()->addHours(config('shop.payment_expiry_hours')),
        ]);

        // Kuota voucher dipesan sekarang dengan UPDATE bersyarat (atomik), dikembalikan oleh Order::release().
        if ($voucher = $summary->voucher) {
            $reserved = Voucher::whereKey($voucher->id)
                ->where(fn ($q) => $q->whereNull('quota')->orWhereColumn('used_count', '<', 'quota'))
                ->increment('used_count');
            if (! $reserved) {
                throw ValidationException::withMessages(['checkout' => "Kuota voucher {$voucher->code} baru saja habis. Hapus voucher di keranjang untuk melanjutkan."]);
            }
        }

        foreach ($summary->rows as $r) {
            $variant = $r->item->variant;
            $order->items()->create([
                'product_variant_id' => $variant->id,
                'product_name' => $r->product->name,
                'color' => $variant->color,
                'size' => $variant->size,
                'unit_price' => $r->unit,
                'qty' => $r->item->qty,
                'line_total' => $r->line,
            ]);
            Stock::move($variant, -$r->item->qty, 'sale_web', $order->id);
        }

        return $order;
    }
}
