<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public const SORTS = [
        'terbaru' => 'Terbaru',
        'termurah' => 'Harga terendah',
        'termahal' => 'Harga tertinggi',
        'terlaris' => 'Terlaris',
    ];

    public const PRICE_MIN = 50000;

    public const PRICE_MAX = 500000;

    public function index(Request $request, ?Category $category = null)
    {
        abort_if($category && ! $category->is_active, 404);

        $f = $request->validate([
            'q' => 'nullable|string|max:100',
            'kategori' => 'nullable|array', 'kategori.*' => 'string',
            'brand' => 'nullable|array', 'brand.*' => 'string',
            'warna' => 'nullable|array', 'warna.*' => 'string',
            'bahan' => 'nullable|array', 'bahan.*' => 'string',
            'ukuran' => 'nullable|string|max:20',
            'min' => 'nullable|integer|min:0',
            'max' => 'nullable|integer|min:0',
            'urut' => 'nullable|in:'.implode(',', array_keys(self::SORTS)),
        ]);

        // Ujung slider = tanpa batas
        if (($f['min'] ?? 0) <= self::PRICE_MIN) unset($f['min']);
        if (($f['max'] ?? PHP_INT_MAX) >= self::PRICE_MAX) unset($f['max']);

        // Lingkup halaman: kategori ini + sub-kategori aktifnya (atau semua produk aktif)
        $scope = Product::where('is_active', true)
            ->when($category, fn (Builder $q) => $q->whereIn('category_id', $category->children()->where('is_active', true)->pluck('id')->push($category->id)));

        $products = (clone $scope)
            ->when($f['q'] ?? null, fn (Builder $q, $term) => $q->where('name', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->when($f['kategori'] ?? null, fn (Builder $q, $slugs) => $q->whereIn('category_id', Category::whereIn('slug', $slugs)->select('id')))
            ->when($f['brand'] ?? null, fn (Builder $q, $slugs) => $q->whereIn('brand_id', Brand::whereIn('slug', $slugs)->select('id')))
            ->when($f['bahan'] ?? null, fn (Builder $q, $materials) => $q->whereIn('material', $materials))
            ->when($f['warna'] ?? null, fn (Builder $q, $colors) => $q->whereHas('variants', fn ($v) => $v->whereIn('color', $colors)))
            ->when($f['ukuran'] ?? null, fn (Builder $q, $size) => $q->whereHas('variants', fn ($v) => $v->where('size', $size)))
            ->when($f['min'] ?? null, fn (Builder $q, $min) => $q->where('price', '>=', $min))
            ->when($f['max'] ?? null, fn (Builder $q, $max) => $q->where('price', '<=', $max))
            ->tap(fn (Builder $q) => match ($f['urut'] ?? 'terbaru') {
                'termurah' => $q->orderBy('price'),
                'termahal' => $q->orderByDesc('price'),
                'terlaris' => $q->orderByDesc('sold_count'),
                default => $q->latest('id'),
            })
            ->with('images')
            ->paginate(config('shop.per_page'))
            ->withQueryString();

        return view('catalog.index', [
            'category' => $category,
            'products' => $products,
            'filters' => $f,
            'facets' => $this->facets($scope, $category),
        ]);
    }

    /** Pilihan filter beserta jumlah produk dalam lingkup halaman (tanpa filter lain). */
    private function facets(Builder $scope, ?Category $category): array
    {
        $ids = (clone $scope)->select('id');
        $counts = fn (string $col) => (clone $scope)->groupBy($col)->selectRaw("$col, count(*) as n")->pluck('n', $col);

        $byCategory = $counts('category_id');
        $byBrand = $counts('brand_id');

        return [
            'categories' => Category::whereIn('id', $byCategory->keys())
                ->when($category, fn ($q) => $q->where('id', '!=', $category->id))
                ->orderBy('sort')->get()
                ->map(fn ($c) => ['value' => $c->slug, 'label' => $c->name, 'count' => $byCategory[$c->id]]),
            'brands' => Brand::whereIn('id', $byBrand->keys())->where('is_active', true)->orderBy('sort')->get()
                ->map(fn ($b) => ['value' => $b->slug, 'label' => $b->name, 'count' => $byBrand[$b->id]]),
            'materials' => $counts('material')->filter(fn ($n, $m) => $m !== '')
                ->map(fn ($n, $m) => ['value' => $m, 'label' => $m, 'count' => $n])->values(),
            'colors' => ProductVariant::whereIn('product_id', $ids)
                ->select('color', 'color_hex')->distinct()->orderBy('color')->get(),
            'sizes' => collect(['S', 'M', 'L', 'XL', 'XXL', 'All size'])
                ->intersect(ProductVariant::whereIn('product_id', $ids)->distinct()->pluck('size'))->values(),
        ];
    }
}
