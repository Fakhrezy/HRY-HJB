<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\RestockRequest;
use App\Models\User;

class DashboardController extends Controller
{
    public const PAID = ['paid', 'processing', 'shipped', 'completed'];

    public function __invoke()
    {
        $threshold = (int) setting('low_stock_threshold', 5);
        $revenue = fn ($from) => (int) Order::whereIn('status', self::PAID)->where('paid_at', '>=', $from)->sum('total');

        return view('admin.dashboard', [
            'awaiting' => Order::where('status', 'awaiting_confirmation')->withSum('items', 'qty')->oldest()->get(),
            'toShip' => Order::whereIn('status', ['paid', 'processing'])->oldest('paid_at')->get(),
            'pendingCount' => Order::where('status', 'pending_payment')->count(),
            'heldQty' => (int) OrderItem::whereHas('order', fn ($q) => $q->where('status', 'pending_payment'))->sum('qty'),
            'resellersPending' => User::where('role', 'reseller')->where('reseller_status', 'pending')->count(),
            'threshold' => $threshold,
            'lowStock' => ProductVariant::with('product')->where('stock', '<', $threshold)
                ->whereHas('product', fn ($q) => $q->where('is_active', true))->orderBy('stock')->limit(10)->get(),
            'mostRequested' => RestockRequest::whereNull('notified_at')->selectRaw('product_variant_id, count(*) as total')
                ->groupBy('product_variant_id')->orderByDesc('total')->limit(5)->with('variant.product')->get(),
            'revenueToday' => $revenue(today()),
            'revenueMonth' => $revenue(today()->startOfMonth()),
        ]);
    }
}
