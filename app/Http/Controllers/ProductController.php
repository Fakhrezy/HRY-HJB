<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class ProductController extends Controller
{
    private const SIZE_ORDER = ['S', 'M', 'L', 'XL', 'XXL', 'All size'];

    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);

        $product->load(['brand', 'category.parent', 'images', 'variants']);

        $variants = $product->variants
            ->sortBy(fn ($v) => [array_search($v->size, self::SIZE_ORDER) === false ? 99 : array_search($v->size, self::SIZE_ORDER), $v->id])
            ->values()
            ->map(fn ($v) => ['id' => $v->id, 'color' => $v->color, 'hex' => $v->color_hex, 'size' => $v->size, 'stock' => $v->stock]);

        // FR-08: kategori yang sama dulu, lalu kategori saudara/induk (satu induk)
        $root = $product->category->parent_id ?? $product->category_id;
        $related = Category::where('id', $root)->orWhere('parent_id', $root)->pluck('id');
        $similar = Product::where('is_active', true)->whereKeyNot($product->id)->whereIn('category_id', $related)
            ->with('images')
            ->orderByRaw('category_id = ? desc', [$product->category_id])
            ->latest('id')->take(4)->get();

        return view('product.show', compact('product', 'variants', 'similar'));
    }
}
