<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

/** Lacak pesanan (FR-25): pemilik yang login, atau siapa pun yang punya tautan ?token=. */
class OrderController extends Controller
{
    public function show(Request $request, Order $order)
    {
        $owner = $order->user_id && $order->user_id === $request->user()?->id;
        $token = is_string($request->query('token')) && hash_equals($order->access_token, $request->query('token'));
        abort_unless($owner || $token, 404);

        return view('orders.show', ['order' => $order->load('items')]);
    }
}
