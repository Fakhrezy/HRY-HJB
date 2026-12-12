<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Support\ShoppingCart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        return view('cart.index', (array) ShoppingCart::summary(ShoppingCart::get()));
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
