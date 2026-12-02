<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function __invoke()
    {
        // Sub-kategori (atau induk tanpa anak) yang punya produk, maksimal 6
        $categories = Category::nav()
            ->flatMap(fn ($c) => $c->children->isEmpty() ? [$c] : $c->children)
            ->filter(fn ($c) => $c->products_count > 0)
            ->take(6)
            ->values();

        $featured = Product::where('is_active', true)->where('is_featured', true)
            ->with('images')->latest('id')->take(8)->get();

        $bestsellers = Product::where('is_active', true)->whereNotIn('id', $featured->modelKeys())
            ->with('images')->orderByDesc('sold_count')->take(8)->get();

        return view('home', compact('categories', 'featured', 'bestsellers'));
    }
}
