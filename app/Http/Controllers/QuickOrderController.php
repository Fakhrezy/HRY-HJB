<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Exceptions\ShippingUnavailable;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Notifications\QuickOrderSubmitted;
use App\Support\Phone;
use App\Support\Pricing;
use App\Support\ShippingRates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Order Cepat mitra (FR-43): banyak varian sekaligus, dikonfirmasi admin sebelum dibayar. */
class QuickOrderController extends Controller
{
    public function create(Request $request)
    {
        $user = $request->user();
        // ponytail: semua produk aktif dalam satu halaman, difilter di browser agar qty tidak hilang saat ganti filter.
        // Paginasi/AJAX jika katalog melewati ±1000 varian.
        $products = Product::where('is_active', true)
            ->whereHas('brand', fn ($q) => $q->where('is_active', true))
            ->with(['brand', 'category.parent', 'variants' => fn ($q) => $q->orderBy('color')->orderBy('size')])
            ->orderBy('name')->get()
            ->each(fn (Product $p) => $p->unit_price = Pricing::unitPrice($p, $user));

        return view('quick-order.create', [
            'products' => $products,
            'brands' => Brand::where('is_active', true)->orderBy('sort')->get(),
            'categories' => Category::nav(),
            'user' => $user,
        ]);
    }

    /** Simpan order menunggu konfirmasi admin. Stok BELUM ditahan (keputusan #15, design §3.8). */
    public function store(Request $request)
    {
        $user = $request->user();
        $request->merge(['phone' => Phone::clean($request->phone)]);
        $data = $request->validate(['qty' => ['required', 'array'], 'qty.*' => ['nullable', 'integer', 'min:0', 'max:9999']]
            + CheckoutController::SHIPPING_RULES, CheckoutController::SHIPPING_MESSAGES + ['qty.*.integer' => 'Jumlah harus angka.']);

        $qty = collect($data['qty'])->map(fn ($n) => (int) $n)->filter(fn ($n) => $n > 0);
        $variants = ProductVariant::whereIn('id', $qty->keys())
            ->whereHas('product', fn ($q) => $q->where('is_active', true)->whereHas('brand', fn ($b) => $b->where('is_active', true)))
            ->with('product')->get()->keyBy('id');
        if ($variants->isEmpty()) {
            return back()->withInput()->withErrors(['order' => 'Isi jumlah minimal untuk satu varian.']);
        }

        $over = $variants->filter(fn ($v) => $qty[$v->id] > $v->stock)
            ->map(fn ($v) => "{$v->product->name} {$v->color}/{$v->size} (stok {$v->stock})");
        if ($over->isNotEmpty()) {
            return back()->withInput()->withErrors(['order' => 'Jumlah melebihi stok: '.$over->join(', ').'.']);
        }

        $lines = $variants->map(fn ($v) => ['variant' => $v, 'qty' => $qty[$v->id], 'unit' => Pricing::unitPrice($v->product, $user)]);
        $weight = $lines->sum(fn ($l) => $l['variant']->product->weight_grams * $l['qty']);

        try {
            $rate = ShippingRates::pick($data['destination_id'], $weight, $data['shipping']);
        } catch (ShippingUnavailable $e) {
            report($e);

            return back()->withInput()->withErrors(['shipping' => 'Ongkir sedang tidak bisa dihitung, coba lagi.']);
        }
        if (! $rate) {
            return back()->withInput()->withErrors(['shipping' => 'Layanan kurir ini tidak tersedia lagi. Silakan pilih ulang.']);
        }

        $subtotal = $lines->sum(fn ($l) => $l['unit'] * $l['qty']);
        $order = DB::transaction(function () use ($user, $data, $lines, $weight, $rate, $subtotal) {
            $order = Order::create([
                'number' => Order::newNumber(),
                'user_id' => $user->id,
                'email' => $user->email,
                'access_token' => Str::random(32),
                'type' => 'reseller_quick',
                'recipient_name' => $data['recipient_name'],
                'phone' => Phone::normalize($data['phone']),
                'address' => $data['address'],
                'destination_id' => (string) (int) $data['destination_id'],
                'destination_label' => $data['destination_label'],
                'total_weight_grams' => $weight,
                'courier_code' => $rate['courier'],
                'courier_service' => $rate['service'],
                'courier_name' => $rate['name'],
                'shipping_cost' => $rate['cost'],
                'shipping_etd' => $rate['etd'],
                'subtotal' => $subtotal,
                'total' => $subtotal + $rate['cost'],
                'notes' => $data['notes'] ?? null,
                'status' => 'awaiting_confirmation',
            ]);
            foreach ($lines as $l) {
                $order->items()->create([
                    'product_variant_id' => $l['variant']->id,
                    'product_name' => $l['variant']->product->name,
                    'color' => $l['variant']->color,
                    'size' => $l['variant']->size,
                    'unit_price' => $l['unit'],
                    'qty' => $l['qty'],
                    'line_total' => $l['unit'] * $l['qty'],
                ]);
            }

            return $order;
        });

        $order->customer()->notify(new QuickOrderSubmitted($order));
        admin_notifiable()->notify(new QuickOrderSubmitted($order, toAdmin: true));

        $user->update([
            'phone' => $order->phone,
            'address' => $order->address,
            'destination_id' => $order->destination_id,
            'destination_label' => $order->destination_label,
        ]);

        return redirect()->route('orders.show', $order)->with('status', "Pesanan {$order->number} terkirim dan sedang dicek admin.");
    }
}
