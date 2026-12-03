<?php

namespace App\Http\Controllers;

use App\Support\ShoppingCart;
use Illuminate\Http\Request;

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
}
