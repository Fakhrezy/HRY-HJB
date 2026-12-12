@extends('layouts.shop')

@section('title', 'Order Cepat')

@php
    $variantData = $products->flatMap(fn ($p) => $p->variants->mapWithKeys(fn ($v) => [$v->id => ['price' => $p->unit_price, 'weight' => $p->weight_grams, 'stock' => $v->stock]]));
@endphp

@section('content')
<div class="mx-auto max-w-[1440px] px-6 lg:px-16"
     x-data="quickOrder(@js(['variants' => $variantData, 'qty' => (object) array_filter((array) old('qty', []))]))">
    <div class="border-b border-line pb-8 pt-12">
        <h1 class="font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">Order Cepat</h1>
        <p class="mt-2 text-[16px] leading-6 text-ink-2">Isi jumlah untuk banyak varian sekaligus dengan harga grosir level {{ $user->resellerLevel?->name ?? '-' }}. Pesanan dicek admin dulu, lalu link bayar dikirim lewat WhatsApp. <a href="{{ route('orders.index') }}" class="link-underline text-ink">Riwayat pesanan</a></p>
    </div>

    @error('order')
        <p class="mt-6 bg-error/10 px-4 py-3 text-[14px] leading-5 text-error" role="alert">{{ $message }}</p>
    @enderror

    <form method="POST" action="{{ route('quick-order.store') }}" class="grid gap-12 py-10 lg:grid-cols-[1fr_380px]" novalidate
          x-data="{ shipping: null }" @shipping-changed="shipping = $event.detail.cost">
        @csrf
        <div class="space-y-12">
        <section aria-label="Daftar varian">
            <div class="grid gap-4 sm:grid-cols-3" role="search">
                <div>
                    <label class="label-mono mb-2 block" for="f-brand">Brand</label>
                    <select id="f-brand" class="input" x-model="brand">
                        <option value="">Semua brand</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->slug }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label-mono mb-2 block" for="f-category">Kategori</label>
                    <select id="f-category" class="input" x-model="category">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->slug }}">{{ $c->name }}</option>
                            @foreach ($c->children as $k)
                                <option value="{{ $k->slug }}">— {{ $k->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label-mono mb-2 block" for="f-q">Cari produk</label>
                    <input id="f-q" type="search" class="input" placeholder="Nama produk" x-model="q">
                </div>
            </div>

            @forelse ($products as $p)
                <div class="mt-8" x-show="visible(@js(['brand' => $p->brand->slug, 'categories' => array_values(array_filter([$p->category?->slug, $p->category?->parent?->slug])), 'name' => Str::lower($p->name)]))">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-line-strong pb-2">
                        <h2 class="font-serif text-[18px] font-bold leading-7">{{ $p->name }} <span class="font-sans text-[12px] font-normal text-ink-2">{{ $p->brand->name }}</span></h2>
                        <span class="text-[14px] leading-5">Grosir <span class="price !text-[14px]">{{ rupiah($p->unit_price) }}</span> <span class="text-ink-2 line-through">{{ rupiah($p->price) }}</span></span>
                    </div>
                    <table class="w-full text-[14px] leading-5">
                        <thead class="sr-only"><tr><th>Warna</th><th>Ukuran</th><th>Stok</th><th>Jumlah</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($p->variants as $v)
                                <tr>
                                    <td class="py-2 pr-4"><span class="inline-flex items-center gap-2">@if ($v->color_hex)<span class="size-3 rounded-full border border-line" style="background: {{ $v->color_hex }}" aria-hidden="true"></span>@endif{{ $v->color }}</span></td>
                                    <td class="py-2 pr-4">{{ $v->size }}</td>
                                    <td class="py-2 pr-4 text-ink-2">{{ $v->stock > 0 ? 'Stok '.$v->stock : 'Habis' }}</td>
                                    <td class="w-28 py-2">
                                        <input type="number" name="qty[{{ $v->id }}]" min="0" max="{{ $v->stock }}" inputmode="numeric" placeholder="0"
                                               class="input !py-2 text-right disabled:opacity-40" x-model="qty[{{ $v->id }}]" @disabled($v->stock < 1)
                                               :class="(parseInt(qty[{{ $v->id }}]) || 0) > {{ $v->stock }} && '!border-error'"
                                               aria-label="Jumlah {{ $p->name }} {{ $v->color }} {{ $v->size }}">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <p class="mt-8 text-ink-2">Belum ada produk.</p>
            @endforelse
        </section>

        <section aria-labelledby="h-kirim" class="border-t border-line pt-10">
            <h2 id="h-kirim" class="font-serif text-[24px] font-medium leading-8">Pengiriman</h2>
            <div class="mt-5 grid gap-x-5 sm:grid-cols-2">
                @foreach ([
                    ['recipient_name', 'Nama penerima', 'text', 'name', $user->name],
                    ['phone', 'Nomor telepon', 'tel', 'tel', $user->phone ? '0'.substr($user->phone, 2) : null],
                ] as [$name, $label, $type, $autocomplete, $default])
                    <div>
                        <label class="label-mono mb-2 block" for="{{ $name }}">{{ $label }}</label>
                        <input id="{{ $name }}" name="{{ $name }}" class="input" type="{{ $type }}" autocomplete="{{ $autocomplete }}" value="{{ old($name, $default) }}" required
                               @error($name) aria-invalid="true" aria-describedby="{{ $name }}-err" @enderror>
                        <p class="field-error" id="{{ $name }}-err" role="alert">{{ $errors->first($name) }}</p>
                    </div>
                @endforeach
                <div class="sm:col-span-2">
                    <label class="label-mono mb-2 block" for="address">Alamat lengkap</label>
                    <textarea id="address" name="address" class="input" rows="3" autocomplete="street-address" required
                              @error('address') aria-invalid="true" aria-describedby="address-err" @enderror>{{ old('address', $user->address) }}</textarea>
                    <p class="field-error" id="address-err" role="alert">{{ $errors->first('address') }}</p>
                </div>
            </div>
            <x-shipping-picker class="mt-5" :weight="0" :destination-id="$user->destination_id" :destination-label="$user->destination_label" />
            <label class="label-mono mb-2 mt-5 block" for="notes">Catatan <span class="normal-case tracking-normal text-ink-2">(opsional)</span></label>
            <textarea id="notes" name="notes" class="input" rows="2" maxlength="500">{{ old('notes') }}</textarea>
        </section>
        </div>

        <aside class="lg:sticky lg:top-24 lg:self-start" aria-label="Ringkasan order">
            <div class="border border-line bg-surface p-6">
                <h2 class="label-mono">Ringkasan</h2>
                <dl class="mt-4 space-y-3 text-[16px] leading-6" aria-live="polite">
                    <div class="flex justify-between"><dt>Total</dt><dd><span x-text="pcs">0</span> pcs</dd></div>
                    <div class="flex justify-between"><dt>Subtotal grosir</dt><dd class="price !text-[16px]" x-text="rupiah(subtotal)">Rp 0</dd></div>
                    <div class="flex justify-between"><dt>Ongkos kirim</dt><dd class="price !text-[16px]" x-text="shipping === null ? '—' : rupiah(shipping)">—</dd></div>
                </dl>
                <div class="mt-4 flex items-baseline justify-between border-t border-line pt-4">
                    <span class="font-serif text-[18px] font-bold">Total</span>
                    <span class="price !text-[20px]" x-text="rupiah(subtotal + (shipping ?? 0))">Rp 0</span>
                </div>
                <p x-show="overStock" x-cloak class="mt-3 text-[12px] leading-4 text-error">Ada jumlah yang melebihi stok.</p>
                <button type="submit" class="btn btn-primary mt-6 w-full disabled:cursor-not-allowed disabled:opacity-40" :disabled="!pcs || overStock || shipping === null">Kirim Pesanan</button>
                <p class="mt-4 text-[12px] leading-4 text-ink-2">Stok belum ditahan sampai admin mengonfirmasi. Link bayar berlaku 24 jam setelah dikonfirmasi.</p>
            </div>
        </aside>
    </form>
</div>
@endsection
