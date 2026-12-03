<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Support\Pricing;
use App\Support\ShoppingCart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $items = ShoppingCart::get()?->items()->with('variant.product.images')->oldest('id')->get() ?? collect();

        // Harga selalu dihitung ulang di server (FR-22).
        $rows = $items->map(fn (CartItem $i) => (object) [
            'item' => $i,
            'product' => $i->variant->product,
            'unit' => $unit = Pricing::unitPrice($i->variant->product, $request->user()),
            'line' => $unit * $i->qty,
            'stock' => $stock = ShoppingCart::available($i->variant),
            'problem' => $stock < 1 ? 'Habis' : ($i->qty > $stock ? "Stok tersisa {$stock}" : null),
        ]);

        return view('cart.index', [
            'rows' => $rows,
            'subtotal' => $rows->sum('line'),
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
