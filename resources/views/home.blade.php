@extends('layouts.shop')

@section('content')
    {{-- Hero --}}
    <section class="bg-canvas pt-24">
        <div class="mx-auto max-w-[1440px] px-6 text-center lg:px-16">
            <p class="eyebrow">Koleksi Terbaik</p>
            <h1 class="mt-4 font-serif text-[clamp(2.5rem,6vw,4rem)] font-normal leading-[1.0625] tracking-[-0.02em]">
                Anggun dalam kesederhanaan,<br>
                <span class="text-accent">dipilih dengan seksama.</span>
            </h1>
            <p class="mx-auto mt-6 max-w-xl text-[18px] leading-7">Jelajahi hijab dan busana muslim pilihan, dirancang untuk setiap musim dan setiap kesempatan.</p>
            <a href="{{ url('/katalog') }}" class="btn btn-primary mt-8">Jelajahi Koleksi</a>
        </div>
        <div class="mx-auto mt-16 max-w-[1056px] px-6 lg:px-0">
            <div class="aspect-[16/5] w-full bg-photo" role="img" aria-label="Foto lineup koleksi"></div>
        </div>
    </section>

    <div class="bg-canvas">
        {{-- Kategori --}}
        @if ($categories->isNotEmpty())
            <section class="mx-auto max-w-[1440px] px-6 py-12 lg:px-16" aria-label="Kategori">
                <div class="mx-auto grid max-w-[1056px] grid-cols-3 gap-y-8 lg:grid-cols-6">
                    @foreach ($categories as $cat)
                        <a href="{{ url('/katalog/'.$cat->slug) }}" @class(['group flex flex-col items-center gap-3 px-4', 'border-l border-line-strong/40' => ! $loop->first])>
                            <div class="flex size-16 items-center justify-center rounded-full bg-photo text-ink transition duration-200 group-hover:scale-105 group-hover:text-accent" aria-hidden="true">
                                <x-category-icon :slug="$cat->slug" class="size-10" />
                            </div>
                            <div class="text-center">
                                <p class="text-[14px] font-medium leading-5 group-hover:text-accent">{{ $cat->name }}</p>
                                <p class="text-[12px] leading-4 text-ink-2">{{ $cat->products_count }} item</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Pilihan Minggu Ini: 4 kartu bento, sisanya baris persegi --}}
        @if ($featured->isNotEmpty())
            <section class="mx-auto max-w-[1440px] px-6 pb-16 pt-8 lg:px-16">
                @include('partials.section-heading', ['eyebrow' => 'Kedatangan Baru', 'title' => 'Pilihan Minggu Ini'])
                <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @foreach ($featured->take(4) as $product)
                        @php($layout = [['col-span-2 row-span-2 min-h-[420px]', 'fill'], ['row-span-2 min-h-[420px]', 'fill'], ['', 'aspect-[4/3]'], ['', 'aspect-[4/3]']][$loop->index])
                        <div class="{{ $layout[0] }}"><x-product-card :product="$product" :ratio="$layout[1]" /></div>
                    @endforeach
                </div>
                @if ($featured->count() > 4)
                    <div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
                        @foreach ($featured->skip(4) as $product)
                            <x-product-card :product="$product" ratio="aspect-square" />
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Banner kapsul --}}
        <section class="mx-auto max-w-[1440px] px-6 pb-16 lg:px-16" aria-label="Promosi koleksi kapsul">
            <div class="relative flex min-h-[320px] items-center bg-photo px-8 py-12 lg:px-16">
                <div class="max-w-md">
                    <p class="eyebrow !text-accent-strong">Kapsul Koleksi</p>
                    <h2 class="mt-3 text-balance font-serif text-[32px] font-medium leading-10">Tampil percaya diri, setiap hari.</h2>
                    <p class="mt-4 text-[14px] leading-5 text-[#4F473C]">Koleksi kapsul yang dirancang untuk dipadupadankan dan dipakai berulang kali.</p>
                    <a href="{{ url('/katalog') }}" class="btn btn-primary btn-sm mt-6">Lihat Koleksi</a>
                </div>
            </div>
        </section>

        {{-- Paling Diminati --}}
        @if ($bestsellers->isNotEmpty())
            <section class="mx-auto max-w-[1440px] px-6 pb-24 lg:px-16">
                @include('partials.section-heading', ['eyebrow' => 'Terlaris', 'title' => 'Paling Diminati', 'href' => url('/katalog?urut=terlaris')])
                <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-6 lg:grid-cols-4">
                    @foreach ($bestsellers as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Band reseller --}}
    <section class="bg-ink text-canvas" aria-label="Daftar reseller">
        <div class="mx-auto flex max-w-[1440px] flex-col items-start justify-between gap-8 px-6 py-16 lg:flex-row lg:items-center lg:px-16">
            <div class="max-w-2xl">
                <p class="font-mono text-[12px] font-medium uppercase tracking-[0.08em] text-banner">Untuk Mitra</p>
                <h2 class="mt-3 font-serif text-[32px] font-medium leading-10">Bergabung sebagai Reseller Hureeya</h2>
                <p class="mt-4 text-[16px] leading-6 text-[#D8D3C9]">Dapatkan harga bertingkat sesuai level, pemesanan partai besar, dan stok yang selalu diperbarui.</p>
            </div>
            <a href="{{ url('/daftar-reseller') }}" class="btn bg-canvas text-ink hover:bg-accent hover:text-canvas">Daftar Reseller</a>
        </div>
    </section>
@endsection
