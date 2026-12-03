<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\Voucher;
use App\Support\CartTotals;
use App\Support\ShoppingCart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $cart = ShoppingCart::get();
        $rows = ShoppingCart::lines($cart);
        $subtotal = $rows->sum('line');

        // Voucher dicek ulang setiap render: subtotal/peran bisa berubah setelah diterapkan.
        $voucher = Voucher::findCode($cart?->voucher_code);
        $voucherProblem = null;
        if ($cart?->voucher_code) {
            $voucherProblem = $voucher ? $voucher->problem($subtotal, $request->user()) : 'Kode voucher tidak valid.';
        }

        return view('cart.index', [
            'rows' => $rows,
            'voucherCode' => $cart?->voucher_code,
            'voucherProblem' => $voucherProblem,
            'totals' => CartTotals::calculate($subtotal, $voucherProblem ? null : $voucher),
            'canCheckout' => $rows->isNotEmpty() && $rows->every(fn ($r) => ! $r->problem),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(
            ['variant_id' => ['required', 'integer'], 'qty' => ['required', 'integer', 'min:1']],
            ['variant_id.required' => 'Pilih warna dan ukuran terlebih dahulu.'],
        );
        $variant = ProductVariant::with('product')->findOrFail($data['variant_id']);

        ShoppingCart::add($variant, $data['qty']);

        return redirect()->route('cart.index')->with('status', $variant->product->name.' ditambahkan ke keranjang.');
    }

    public function update(Request $request, CartItem $item)
    {
        $this->authorizeItem($item);
        $data = $request->validate(['qty' => ['required', 'integer', 'min:1']]);

        ShoppingCart::setQty($item, $data['qty']);

        return redirect()->route('cart.index');
    }

    public function destroy(CartItem $item)
    {
        $this->authorizeItem($item);
        $item->delete();

        return redirect()->route('cart.index');
    }

    private function authorizeItem(CartItem $item): void
    {
        abort_unless($item->cart_id === ShoppingCart::get()?->id, 404);
    }
}
