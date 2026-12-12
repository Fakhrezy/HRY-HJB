<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** FR-42: brand dinamis (nama, slug, logo, aktif, urutan). */
class BrandController extends Controller
{
    public function index()
    {
        return view('admin.brands.index', ['brands' => Brand::withCount('products')->orderBy('sort')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.brands.form', ['brand' => new Brand(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        Brand::create($this->validated($request, new Brand));

        return redirect()->route('admin.brand.index')->with('status', 'Brand ditambahkan.');
    }

    public function edit(Brand $brand)
    {
        return view('admin.brands.form', compact('brand'));
    }

    public function update(Request $request, Brand $brand)
    {
        $brand->update($this->validated($request, $brand));

        return redirect()->route('admin.brand.index')->with('status', 'Brand disimpan.');
    }

    public function destroy(Brand $brand)
    {
        if ($brand->products()->exists()) {
            return back()->withErrors(['brand' => "Brand {$brand->name} masih dipakai produk. Nonaktifkan saja."]);
        }
        $brand->logo && Storage::disk('public')->delete($brand->logo);
        $brand->delete();

        return back()->with('status', 'Brand dihapus.');
    }

    private function validated(Request $request, Brand $brand): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'max:100', Rule::unique('brands')->ignore($brand)],
            'sort' => ['nullable', 'integer', 'min:0'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);
        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        if ($request->hasFile('logo')) {
            $brand->logo && Storage::disk('public')->delete($brand->logo);
            $data['logo'] = $request->file('logo')->store('brands', 'public');
        } else {
            unset($data['logo']);
        }

        return $data;
    }
}
