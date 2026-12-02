@extends('layouts.shop')

@php
    $title = $category ? ($category->parent_id ? $category->name : 'Semua '.$category->name) : (filled($filters['q'] ?? null) ? 'Hasil pencarian' : 'Semua Produk');
    $crumbs = ['Beranda' => url('/')];
    if ($category?->parent) $crumbs[$category->parent->name] = url('/katalog/'.$category->parent->slug);
    $crumbs[$category?->name ?? 'Katalog'] = null;
@endphp

@section('title', $title)

@section('content')
    <div class="mx-auto max-w-[1440px] px-6 lg:px-16">
        <x-breadcrumb :items="$crumbs" class="pt-8" />
        <div class="border-b border-line pb-10 pt-6">
            <h1 class="font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">{{ $title }}</h1>
            <p class="mt-2 text-[14px] leading-5 text-ink-2">
                @if (filled($filters['q'] ?? null))
                    {{ $products->total() }} produk untuk “{{ $filters['q'] }}”.
                @else
                    {{ $products->total() }} produk pilihan.
                @endif
            </p>
        </div>

        <div class="grid gap-12 py-10 lg:grid-cols-[220px_1fr]">
            @include('catalog.filters')

            <section aria-label="Daftar produk">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <p class="font-mono text-[12px] tabular-nums text-ink-2">
                        @if ($products->total())
                            Menampilkan {{ $products->firstItem() }}–{{ $products->lastItem() }} dari {{ $products->total() }}
                        @endif
                    </p>
                    <label class="flex items-center gap-2 text-[14px]">
                        <span class="sr-only">Urutkan</span>
                        <select name="urut" form="filter-form" onchange="this.form.requestSubmit()" class="h-10 border border-line-strong bg-surface py-0 pl-4 pr-10 text-[14px] focus:border-ink focus:ring-0">
                            @foreach (\App\Http\Controllers\CatalogController::SORTS as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['urut'] ?? 'terbaru') === $value)>{{ $loop->first ? 'Urutkan: '.$label : $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                @if ($products->isEmpty())
                    <div class="mt-6 border border-line bg-surface px-6 py-16 text-center">
                        <p class="font-serif text-[24px] leading-8">Produk tidak ditemukan.</p>
                        <p class="mt-2 text-[14px] text-ink-2">Coba kurangi filter atau ganti kata kunci.</p>
                        <a href="{{ url()->current() }}" class="btn btn-secondary btn-sm mt-6">Hapus semua filter</a>
                    </div>
                @else
                    <div class="mt-6 grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>
                    {{ $products->onEachSide(1)->links('partials.pagination') }}
                @endif
            </section>
        </div>
    </div>
@endsection
