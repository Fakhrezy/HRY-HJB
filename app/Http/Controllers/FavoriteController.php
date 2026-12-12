<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

/** FR-31: favorit untuk pengguna login (tabel pivot favorites). */
class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $products = $request->user()->favorites()->where('is_active', true)->with('images')
            ->orderByPivot('created_at', 'desc')->paginate(24);

        return view('favorites.index', compact('products'));
    }

    public function store(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);
        $request->user()->favorites()->syncWithoutDetaching([$product->id]);

        return back()->with('favorite', 'Disimpan ke favorit.');
    }

    public function destroy(Request $request, Product $product)
    {
        $request->user()->favorites()->detach($product->id);

        return back()->with('favorite', 'Dihapus dari favorit.');
    }
}
