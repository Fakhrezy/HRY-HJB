<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Support\ShoppingCart;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function store(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:50']], ['code.required' => 'Masukkan kode voucher.']);
        $back = redirect()->route('cart.index');
        $cart = ShoppingCart::get();
        $voucher = Voucher::findCode($request->code);

        if (! $cart || ! $voucher) {
            return $back->withErrors(['code' => 'Kode voucher tidak valid.'])->withInput();
        }
        if ($problem = $voucher->problem(ShoppingCart::subtotal($cart), $request->user())) {
            return $back->withErrors(['code' => $problem])->withInput();
        }

        $cart->update(['voucher_code' => $voucher->code]);

        return $back->with('voucher', "Voucher {$voucher->code} diterapkan.");
    }

    public function destroy()
    {
        ShoppingCart::get()?->update(['voucher_code' => null]);

        return redirect()->route('cart.index');
    }
}
