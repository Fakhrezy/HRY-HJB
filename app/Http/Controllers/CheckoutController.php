<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStock;
use App\Exceptions\ShippingUnavailable;
use App\Models\Order;
use App\Support\CartTotals;
use App\Support\Phone;
use App\Support\ShippingRates;
use App\Support\ShoppingCart;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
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
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', Phone::RULE],
            'address' => ['required', 'string', 'max:1000'],
            'destination_id' => ['required', 'digits_between:1,10'],
            'destination_label' => ['required', 'string', 'max:255'],
            'shipping' => ['required', 'string', 'regex:/^[a-z]+\|[A-Za-z0-9 _\-]+$/'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'destination_id.required' => 'Pilih kecamatan tujuan dari daftar.',
            'shipping.required' => 'Pilih layanan kurir.',
        ]);

        $summary = ShoppingCart::summary(ShoppingCart::get());
        if (! $summary->canCheckout) {
            return redirect()->route('cart.index')->withErrors(['qty' => 'Ada item yang stoknya berubah. Periksa keranjang Anda.']);
        }

        // Ongkir dari browser tidak dipercaya: minta ulang ke API untuk layanan yang dipilih (FR-21, FR-22).
        [$courier, $service] = explode('|', $data['shipping'], 2);
        try {
            $rate = collect(ShippingRates::rates($data['destination_id'], $summary->weight))
                ->first(fn ($r) => $r['courier'] === $courier && $r['service'] === $service);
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

        // Prefill checkout berikutnya (design: alamat & tujuan terakhir disimpan di users).
        $request->user()?->update([
            'phone' => $order->phone,
            'address' => $order->address,
            'destination_id' => $order->destination_id,
            'destination_label' => $order->destination_label,
        ]);

        return redirect()->route('orders.show', ['order' => $order, 'token' => $order->access_token]);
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
