<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Image;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** FR-33: produk + varian (stok TIDAK diubah di sini, hanya lewat menu Stok) + foto. */
class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('brand', 'category')->withSum('variants', 'stock')
            ->when($request->query('q'), fn ($q, $s) => $q->where('name', 'like', '%'.$s.'%'))
            ->when($request->query('brand'), fn ($q, $id) => $q->where('brand_id', $id))
            ->when($request->query('kategori'), fn ($q, $id) => $q->where(fn ($w) => $w->where('category_id', $id)
                ->orWhereIn('category_id', Category::where('parent_id', $id)->select('id'))))
            ->latest()->paginate(20);

        return view('admin.products.index', ['products' => $products] + $this->options());
    }

    public function create()
    {
        return view('admin.products.form', ['product' => new Product(['is_active' => true])] + $this->options());
    }

    public function store(Request $request)
    {
        $product = DB::transaction(function () use ($request) {
            $product = Product::create($this->validated($request, new Product));
            $this->syncVariants($request, $product);
            $this->syncImages($request, $product);

            return $product;
        });

        return redirect()->route('admin.produk.edit', $product)->with('status', 'Produk ditambahkan. Isi stok lewat menu Barang Masuk.');
    }

    public function edit(Product $produk)
    {
        return view('admin.products.form', ['product' => $produk->load('variants', 'images')] + $this->options());
    }

    public function update(Request $request, Product $produk)
    {
        DB::transaction(function () use ($request, $produk) {
            $produk->update($this->validated($request, $produk));
            $this->syncVariants($request, $produk);
            $this->syncImages($request, $produk);
        });

        return redirect()->route('admin.produk.edit', $produk)->with('status', 'Produk disimpan.');
    }

    private function options(): array
    {
        return [
            'brands' => Brand::orderBy('sort')->orderBy('name')->get(),
            'categories' => Category::with('children')->whereNull('parent_id')->orderBy('sort')->get(),
        ];
    }

    private function validated(Request $request, Product $product): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'max:255', Rule::unique('products')->ignore($product)],
            'brand_id' => ['required', 'exists:brands,id'],
            'category_id' => ['required', 'exists:categories,id'],
            'material' => ['nullable', 'string', 'max:255'],
            'short_desc' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'details' => ['nullable', 'string', 'max:2000'],
            'care' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'integer', 'min:0'],
            'weight_grams' => ['required', 'integer', 'min:1', 'max:30000'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.color' => ['required', 'string', 'max:50'],
            'variants.*.color_hex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'variants.*.size' => ['required', 'string', 'max:20'],
            'variants.*.sku' => ['nullable', 'string', 'max:50'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpeg,png,webp', 'max:5120'],
            'remove_images' => ['nullable', 'array'],
            'image_colors' => ['nullable', 'array'],
            'image_colors.*' => ['nullable', 'string', 'max:50'],
            'new_images_color' => ['nullable', 'string', 'max:50'],
        ], [
            'variants.required' => 'Tambahkan minimal satu varian.',
            'variants.*.color.required' => 'Warna varian wajib diisi.',
            'variants.*.size.required' => 'Ukuran varian wajib diisi.',
        ]);

        $pairs = collect($data['variants'])->map(fn ($v) => Str::lower(trim($v['color']).'|'.trim($v['size'])));
        if ($pairs->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['variants' => 'Ada varian warna + ukuran yang sama lebih dari sekali.']);
        }

        $data['details'] = collect(preg_split('/\R/', (string) ($data['details'] ?? '')))->map('trim')->filter()->values()->all() ?: null;
        foreach (['is_new', 'is_featured', 'is_active'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        return collect($data)->except(['variants', 'images', 'remove_images', 'image_colors', 'new_images_color'])->all();
    }

    /** Varian baru/diubah disimpan; varian yang dibuang dari form dihapus hanya jika belum punya riwayat stok. */
    private function syncVariants(Request $request, Product $product): void
    {
        $keep = [];
        foreach ($request->input('variants') as $row) {
            $variant = $product->variants()->findOrNew($row['id'] ?? null);
            $sku = trim($row['sku'] ?? '') ?: strtoupper('HRY-'.$product->id.'-'.Str::slug($row['color'], '').'-'.Str::slug($row['size'], ''));
            if (ProductVariant::where('sku', $sku)->whereKeyNot($variant->id)->exists()) {
                throw ValidationException::withMessages(['variants' => "SKU {$sku} sudah dipakai varian lain."]);
            }
            $variant->fill(['color' => trim($row['color']), 'color_hex' => ($row['color_hex'] ?? null) ?: null, 'size' => trim($row['size']), 'sku' => $sku]);
            $product->variants()->save($variant);
            $keep[] = $variant->id;
        }

        foreach ($product->variants()->whereNotIn('id', $keep)->withCount('movements')->get() as $gone) {
            if ($gone->movements_count) {
                throw ValidationException::withMessages(['variants' => "Varian {$gone->color} / {$gone->size} sudah punya riwayat stok dan tidak bisa dihapus."]);
            }
            $gone->delete();
        }
    }

    private function syncImages(Request $request, Product $product): void
    {
        foreach ($product->images()->whereIn('id', (array) $request->input('remove_images'))->get() as $img) {
            str_starts_with($img->path, 'img/') || Storage::disk('public')->delete($img->path);
            $img->delete();
        }
        // Warna foto hanya boleh warna varian produk ini; selain itu = foto untuk semua warna.
        $colors = $product->variants()->pluck('color')->all();
        $color = fn ($c) => in_array($c, $colors, true) ? $c : null;
        foreach ((array) $request->input('image_colors') as $id => $c) {
            $product->images()->whereKey($id)->update(['color' => $color($c)]);
        }
        $sort = (int) $product->images()->max('sort');
        foreach ((array) $request->file('images') as $file) {
            $product->images()->create(['path' => Image::store($file, 'products'), 'sort' => ++$sort, 'color' => $color($request->input('new_images_color'))]);
        }
    }
}
