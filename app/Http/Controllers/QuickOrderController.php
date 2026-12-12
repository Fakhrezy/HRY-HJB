<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\Pricing;
use Illuminate\Http\Request;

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
}
