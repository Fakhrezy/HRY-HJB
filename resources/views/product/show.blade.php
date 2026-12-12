@extends('layouts.shop')

@section('title', $product->name)

@php
    $crumbs = ['Beranda' => url('/')];
    if ($product->category->parent) $crumbs[$product->category->parent->name] = url('/katalog/'.$product->category->parent->slug);
    $crumbs[$product->category->name] = url('/katalog/'.$product->category->slug);
    $crumbs[$product->name] = null;
    $images = $product->images->map(fn ($i) => ['url' => $i->url, 'color' => $i->color])->values();
    $colors = $variants->unique('color')->map(fn ($v) => ['name' => $v['color'], 'hex' => $v['hex']])->values();
    $sizes = $variants->pluck('size')->unique()->values();
    // Setelah submit "Kabari saya" gagal validasi, pilih lagi varian yang diminta.
    $first = $variants->firstWhere('id', (int) old('variant_id')) ?? $variants->firstWhere('stock', '>', 0) ?? $variants->first();
@endphp

@section('content')
    <div class="mx-auto max-w-[1440px] px-6 lg:px-16"
         x-data="productDetail(@js(['variants' => $variants, 'images' => $images, 'color' => $first['color'] ?? null, 'size' => $first['size'] ?? null, 'notify' => $errors->has('phone')]))">
        <x-breadcrumb :items="$crumbs" class="pt-8" />

        <div class="grid gap-12 py-10 lg:grid-cols-[1.5fr_1fr] lg:gap-16">
            {{-- Galeri: foto warna terpilih, atau semua foto jika warna itu tidak punya foto --}}
            <div class="flex gap-4">
                <div class="flex w-16 flex-col gap-3 sm:w-20" x-show="photos.length > 1">
                    <template x-for="(photo, i) in photos" :key="photo.url + i">
                        <button type="button" class="thumb" :aria-pressed="(i === photo_i).toString()" :aria-label="'Foto ' + (i + 1)" @click="photo_i = i">
                            <img :src="photo.url" alt="" class="aspect-[4/5] w-full bg-photo object-cover">
                        </button>
                    </template>
                </div>
                <div class="relative flex-1">
                    <img :src="photos[photo_i]?.url ?? @js(asset('img/placeholder-product.svg'))" src="{{ $images->first()['url'] ?? asset('img/placeholder-product.svg') }}"
                         alt="Foto {{ $product->name }}" class="aspect-[4/5] w-full bg-photo object-cover">
                    @if ($product->is_new)
                        <span class="absolute left-4 top-4 bg-ink px-2 py-0.5 font-mono text-[10px] font-medium uppercase tracking-[0.08em] text-canvas">New</span>
                    @endif
                </div>
            </div>

            <div class="lg:sticky lg:top-24 lg:self-start">
                <p class="eyebrow">{{ $product->brand->name }}</p>
                <h1 class="mt-2 font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">{{ $product->name }}</h1>
                @if ($product->material)
                    <p class="mt-1 text-[14px] leading-5 text-ink-2">{{ $product->material }}</p>
                @endif
                <x-price :product="$product" as="p" class="mt-6 !text-[24px] leading-8" />
                @guest
                    <a href="{{ route('login') }}" class="mt-1 inline-block text-[14px] leading-5 text-accent underline underline-offset-4 hover:text-accent-strong">Masuk sebagai reseller untuk melihat harga grosir</a>
                @endguest
                @if ($product->short_desc)
                    <p class="mt-6 text-[16px] leading-6">{{ $product->short_desc }}</p>
                @endif

                <form method="POST" action="{{ url('/keranjang') }}" class="mt-8">
                    @csrf
                    <input type="hidden" name="variant_id" :value="variant?.id" value="{{ $first['id'] ?? '' }}">

                    <div>
                        <p class="label-mono">Warna: <span class="text-accent-strong" x-text="color">{{ $first['color'] ?? '' }}</span></p>
                        <div class="mt-3 flex flex-wrap gap-3">
                            @foreach ($colors as $c)
                                <button type="button" class="swatch swatch-lg" style="background: {{ $c['hex'] ?? '#e2dacb' }}" aria-label="{{ $c['name'] }}"
                                        :aria-pressed="(color === @js($c['name'])).toString()" @click="pickColor(@js($c['name']))"></button>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-6">
                        <div class="flex items-center justify-between">
                            <p class="label-mono">Ukuran</p>
                            <a href="{{ url('/halaman/panduan-ukuran') }}" class="text-[14px] leading-5 text-accent underline underline-offset-4 hover:text-accent-strong">Panduan ukuran</a>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($sizes as $size)
                                <button type="button" class="chip" :class="soldOut(@js($size)) && 'text-ink-2 line-through'" :aria-pressed="(size === @js($size)).toString()" @click="size = @js($size); clampQty()">{{ $size }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-6">
                        <p class="label-mono">Jumlah</p>
                        <div class="mt-3 flex items-center gap-4">
                            <div class="stepper">
                                <button type="button" aria-label="Kurangi jumlah" @click="qty = Math.max(1, qty - 1)" :disabled="qty <= 1">−</button>
                                <span class="qty" aria-live="polite" x-text="qty">1</span>
                                <button type="button" aria-label="Tambah jumlah" @click="qty = Math.min(stock, qty + 1)" :disabled="qty >= stock">+</button>
                            </div>
                            <input type="hidden" name="qty" :value="qty" value="1">
                            <span class="text-[14px] leading-5 text-ink-2" x-show="stock > 0" x-text="'Tersisa ' + stock">Tersisa {{ $first['stock'] ?? 0 }}</span>
                            <span class="label-mono text-error" x-show="variant && stock < 1" x-cloak>Habis</span>
                        </div>
                    </div>

                    @if ($errors->hasAny(['qty', 'variant_id']))
                        <p class="mt-4 text-[14px] leading-5 text-error" role="alert">{{ $errors->first('qty') ?: $errors->first('variant_id') }}</p>
                    @endif
                    <div class="mt-8 flex flex-col gap-3">
                        <button type="submit" class="btn btn-primary w-full disabled:cursor-not-allowed disabled:opacity-40" :disabled="! variant || stock < 1" @disabled(($first['stock'] ?? 0) < 1)
                                x-text="variant && stock < 1 ? 'Habis' : 'Tambahkan ke Keranjang'">Tambahkan ke Keranjang</button>
                        <button type="button" class="btn btn-secondary w-full" x-show="variant && stock < 1" x-cloak @click="notify = true">Kabari saya</button>
                    </div>
                </form>

                {{-- FR-31: favorit (form terpisah dari form keranjang) --}}
                @auth
                    @php($fav = auth()->user()->favorites()->whereKey($product->id)->exists())
                    <form method="POST" action="{{ route($fav ? 'favorites.destroy' : 'favorites.store', $product) }}" class="mt-3">
                        @csrf
                        @if ($fav) @method('DELETE') @endif
                        <button class="inline-flex items-center gap-2 text-[14px] leading-5 hover:text-accent" aria-pressed="{{ $fav ? 'true' : 'false' }}">
                            <svg @class(['size-5 stroke-current', 'fill-accent text-accent' => $fav, 'fill-none' => ! $fav]) viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                            {{ $fav ? 'Tersimpan di favorit' : 'Simpan ke favorit' }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="mt-3 inline-block text-[14px] leading-5 text-ink-2 underline underline-offset-4">Masuk untuk menyimpan ke favorit</a>
                @endauth
                @if (session('favorite'))
                    <p class="mt-2 text-[14px] leading-5 text-success" role="status">{{ session('favorite') }}</p>
                @endif

                @if (session('restock'))
                    <p class="mt-4 bg-success-subtle px-4 py-3 text-[14px] leading-5 text-success" role="status">{{ session('restock') }}</p>
                @endif

                {{-- FR-47: form terpisah, karena form tidak boleh bersarang di form keranjang --}}
                <form method="POST" :action="@js(url('/kabari')) + '/' + variant?.id" class="mt-4 border border-line bg-surface p-4"
                      x-show="notify && variant && stock < 1" x-cloak>
                    @csrf
                    <input type="hidden" name="variant_id" :value="variant?.id">
                    <label for="restock-phone" class="text-[14px] leading-5">
                        Kabari saya via WhatsApp saat <span x-text="color + ' / ' + size"></span> tersedia lagi.
                    </label>
                    <div class="mt-3 flex gap-2">
                        <input id="restock-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required placeholder="08xxxxxxxxxx"
                               class="input" value="{{ old('phone', auth()->user()?->phone) }}" @error('phone') aria-invalid="true" aria-describedby="restock-phone-error" @enderror>
                        <button type="submit" class="btn btn-primary shrink-0">Kirim</button>
                    </div>
                    @error('phone')
                        <p id="restock-phone-error" class="mt-2 text-[14px] leading-5 text-error">{{ $message }}</p>
                    @enderror
                </form>

                <div class="mt-10 border-b border-line">
                    @foreach (array_filter([
                        'Detail Produk' => $product->details ? '<ul class="list-disc space-y-1 pl-5">'.collect($product->details)->map(fn ($d) => '<li>'.e($d).'</li>')->join('').'</ul>' : null,
                        'Deskripsi' => $product->description ? e($product->description) : null,
                        'Bahan & Perawatan' => $product->care ? e($product->care) : null,
                        'Informasi Pesanan' => 'Pilih warna dan ukuran, lalu tambahkan ke keranjang. Ongkir dihitung otomatis saat checkout.',
                    ]) as $heading => $html)
                        <details class="group border-t border-line py-4" @if ($loop->first) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between font-serif text-[16px] font-bold leading-6">
                                {{ $heading }}
                                <svg class="size-4 fill-none stroke-current transition-transform group-open:rotate-180" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </summary>
                            <div class="mt-3 text-[14px] leading-5 text-ink-2">{!! $html !!}</div>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>

        @if ($similar->isNotEmpty())
            <section class="border-t border-line py-16">
                @include('partials.section-heading', ['eyebrow' => 'Lihat juga', 'title' => 'Produk Serupa', 'href' => url('/katalog/'.$product->category->slug)])
                <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-6 lg:grid-cols-4">
                    @foreach ($similar as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
