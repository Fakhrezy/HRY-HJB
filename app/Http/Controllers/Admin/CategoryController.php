<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** FR-03: kategori induk/anak (2 tingkat), urutan, aktif/nonaktif. */
class CategoryController extends Controller
{
    public function index()
    {
        $all = Category::withCount(['products', 'children'])->orderBy('sort')->orderBy('name')->get();

        return view('admin.categories.index', ['parents' => $all->whereNull('parent_id'), 'all' => $all]);
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category(['is_active' => true]), 'parents' => $this->parents()]);
    }

    public function store(Request $request)
    {
        Category::create($this->validated($request, new Category));

        return redirect()->route('admin.kategori.index')->with('status', 'Kategori ditambahkan.');
    }

    public function edit(Category $kategori)
    {
        return view('admin.categories.form', ['category' => $kategori, 'parents' => $this->parents($kategori)]);
    }

    public function update(Request $request, Category $kategori)
    {
        $kategori->update($this->validated($request, $kategori));

        return redirect()->route('admin.kategori.index')->with('status', 'Kategori disimpan.');
    }

    public function destroy(Category $kategori)
    {
        if ($kategori->products()->exists() || $kategori->children()->exists()) {
            return back()->withErrors(['category' => "Kategori {$kategori->name} masih punya produk atau sub-kategori. Nonaktifkan saja."]);
        }
        $kategori->delete();

        return back()->with('status', 'Kategori dihapus.');
    }

    /** Induk yang boleh dipilih: kategori tingkat atas, selain dirinya sendiri. */
    private function parents(?Category $self = null)
    {
        return Category::whereNull('parent_id')->when($self?->id, fn ($q) => $q->whereKeyNot($self->id))->orderBy('sort')->get();
    }

    private function validated(Request $request, Category $category): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'max:100', Rule::unique('categories')->ignore($category)],
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->whereNull('parent_id'), Rule::notIn([$category->id])],
            'sort' => ['nullable', 'integer', 'min:0'],
        ], ['parent_id.exists' => 'Induk harus kategori tingkat atas.']);
        // Hanya 2 tingkat: kategori yang punya anak tidak boleh dijadikan anak.
        if (($data['parent_id'] ?? null) && $category->exists && $category->children()->exists()) {
            throw ValidationException::withMessages(['parent_id' => 'Kategori yang punya sub-kategori tidak bisa dijadikan sub-kategori.']);
        }
        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
