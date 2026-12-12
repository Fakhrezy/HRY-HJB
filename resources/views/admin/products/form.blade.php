@extends('admin.layout')

@section('title', $product->exists ? $product->name : 'Tambah Produk')

@php
    $variants = old('variants', $product->variants?->map(fn ($v) => $v->only('id', 'color', 'color_hex', 'size', 'sku') + ['stock' => $v->stock])->all() ?? []);
@endphp

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.produk.update', $product) : route('admin.produk.store') }}" class="grid max-w-5xl gap-6 lg:grid-cols-2">
    @csrf
    @if ($product->exists) @method('PUT') @endif

    <section class="border border-line bg-surface p-6 lg:col-span-2">
        <div class="grid gap-x-5 sm:grid-cols-2">
            <x-admin.field label="Nama produk" name="name" :value="$product->name" required class="sm:col-span-2" />
            <x-admin.field label="Slug" name="slug" :value="$product->slug" hint="Kosongkan untuk dibuat dari nama." />
            <x-admin.field label="Bahan" name="material" :value="$product->material" />
            <x-admin.field label="Brand" name="brand_id">
                <select id="f-brand_id" name="brand_id" class="input" required>
                    <option value="">Pilih brand</option>
                    @foreach ($brands as $b)<option value="{{ $b->id }}" @selected(old('brand_id', $product->brand_id) == $b->id)>{{ $b->name }}</option>@endforeach
                </select>
            </x-admin.field>
            <x-admin.field label="Kategori" name="category_id">
                <select id="f-category_id" name="category_id" class="input" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>
                        @foreach ($c->children as $k)<option value="{{ $k->id }}" @selected(old('category_id', $product->category_id) == $k->id)>— {{ $k->name }}</option>@endforeach
                    @endforeach
                </select>
            </x-admin.field>
            <x-admin.field label="Harga eceran (Rp)" name="price" type="number" :value="$product->price" min="0" required />
            <x-admin.field label="Berat (gram)" name="weight_grams" type="number" :value="$product->weight_grams" min="1" required />
            <x-admin.field label="Deskripsi singkat" name="short_desc" :value="$product->short_desc" class="sm:col-span-2" />
            <x-admin.field label="Deskripsi" name="description" class="sm:col-span-2">
                <textarea id="f-description" name="description" rows="4" class="input !h-auto py-3">{{ old('description', $product->description) }}</textarea>
            </x-admin.field>
            <x-admin.field label="Detail produk" name="details" hint="Satu poin per baris.">
                <textarea id="f-details" name="details" rows="4" class="input !h-auto py-3">{{ old('details', implode("\n", $product->details ?? [])) }}</textarea>
            </x-admin.field>
            <x-admin.field label="Bahan & perawatan" name="care">
                <textarea id="f-care" name="care" rows="4" class="input !h-auto py-3">{{ old('care', $product->care) }}</textarea>
            </x-admin.field>
        </div>
        <div class="flex flex-wrap gap-6 text-[14px]">
            @foreach (['is_active' => 'Aktif (tampil di toko)', 'is_new' => 'Label Baru', 'is_featured' => 'Pilihan Minggu Ini'] as $flag => $label)
                <label class="flex items-center gap-2"><input type="checkbox" name="{{ $flag }}" value="1" @checked(old($flag, $product->$flag))> {{ $label }}</label>
            @endforeach
        </div>
    </section>

    <section class="border border-line bg-surface p-6 lg:col-span-2">
        <h2 class="label-mono">Varian</h2>
        <p class="mb-4 mt-1 text-[12px] text-ink-2">Stok tidak diisi di sini. Setelah disimpan, isi stok lewat menu <a href="{{ url('/admin/stok/masuk') }}" class="underline">Barang Masuk</a>. SKU kosong dibuat otomatis.</p>
        @error('variants')<p class="mb-3 text-[14px] text-error" role="alert">{{ $message }}</p>@enderror
        <x-admin.variant-rows :rows="$variants" :blank="['id' => null, 'color' => '', 'color_hex' => '', 'size' => '', 'sku' => '', 'stock' => null]" add-label="Tambah varian">
            <input type="hidden" :name="`variants[${i}][id]`" :value="row.id">
            <label class="text-[12px]">Warna<input class="input !h-10" :name="`variants[${i}][color]`" x-model="row.color" required></label>
            <label class="text-[12px]">Kode warna<input type="color" class="block h-10 w-14 border border-line-strong" :name="`variants[${i}][color_hex]`" x-model="row.color_hex"></label>
            <label class="text-[12px]">Ukuran<input class="input !h-10 w-28" :name="`variants[${i}][size]`" x-model="row.size" required></label>
            <label class="text-[12px]">SKU<input class="input !h-10 w-48" :name="`variants[${i}][sku]`" x-model="row.sku"></label>
            <span class="pb-2 font-mono text-[12px] text-ink-2" x-show="row.stock !== null" x-text="'Stok ' + row.stock"></span>
        </x-admin.variant-rows>
    </section>

    <section class="border border-line bg-surface p-6 lg:col-span-2">
        <h2 class="label-mono mb-4">Foto</h2>
        @error('images.*')<p class="mb-3 text-[14px] text-error" role="alert">{{ $message }}</p>@enderror
        <x-admin.image-uploader :images="$product->images ?? collect()" :colors="$product->variants?->pluck('color')->unique()->values()->all() ?? []" />
        @unless ($product->exists)<p class="mt-2 text-[12px] text-ink-2">Foto bisa dikaitkan ke warna setelah produk disimpan.</p>@endunless
    </section>

    <div class="flex gap-3 lg:col-span-2">
        <button class="btn btn-primary btn-sm">Simpan</button>
        <a href="{{ route('admin.produk.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
        @if ($product->exists && $product->is_active)<a href="{{ route('product.show', $product) }}" class="py-2 text-[14px] underline underline-offset-4" target="_blank">Lihat di toko</a>@endif
    </div>
</form>
@endsection
