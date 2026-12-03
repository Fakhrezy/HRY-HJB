@extends('layouts.shop')

@section('title', 'Checkout')

@php
    $field = fn ($name, $default = null) => old($name, $default);
@endphp

@section('content')
<div class="mx-auto max-w-[1440px] px-6 lg:px-16">
    <div class="border-b border-line pb-8 pt-12">
        <h1 class="font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">Checkout</h1>
        <ol class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-2 font-mono text-[12px] uppercase tracking-[0.08em]">
            <li class="text-ink-2"><a href="{{ route('cart.index') }}" class="link-underline">1 Keranjang</a></li><li class="text-ink-2" aria-hidden="true">—</li>
            <li class="text-ink" aria-current="step">2 Pengiriman</li><li class="text-ink-2" aria-hidden="true">—</li>
            <li class="text-ink-2">3 Pembayaran</li>
        </ol>
    </div>

    @error('checkout')
        <p class="mt-6 bg-error/10 px-4 py-3 text-[14px] leading-5 text-error" role="alert">{{ $message }}</p>
    @enderror

    <form method="POST" action="{{ route('checkout.store') }}" class="grid gap-12 py-10 lg:grid-cols-[1fr_400px]" novalidate
          x-data="{ shipping: null }" @shipping-changed="shipping = $event.detail.cost">
        @csrf
        <div class="space-y-10">
            <section aria-labelledby="h-alamat">
                <h2 id="h-alamat" class="font-serif text-[24px] font-medium leading-8">Alamat Pengiriman</h2>
                <div class="mt-5 grid gap-x-5 sm:grid-cols-2">
                    @foreach ([
                        ['email', 'Email', 'email', 'nama@email.com', 'email', $user?->email, true],
                        ['recipient_name', 'Nama penerima', 'text', 'Nama lengkap', 'name', $user?->name, false],
                        ['phone', 'Nomor telepon', 'tel', '08xx xxxx xxxx', 'tel', $user?->phone ? '0'.substr($user->phone, 2) : null, false],
                    ] as [$name, $label, $type, $placeholder, $autocomplete, $default, $wide])
                        <div @class(['sm:col-span-2' => $wide])>
                            <label class="label-mono mb-2 block" for="{{ $name }}">{{ $label }}</label>
                            <input id="{{ $name }}" name="{{ $name }}" class="input" type="{{ $type }}" placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}" value="{{ $field($name, $default) }}" required
                                   @error($name) aria-invalid="true" aria-describedby="{{ $name }}-err" @enderror>
                            <p class="field-error" id="{{ $name }}-err" role="alert">{{ $errors->first($name) }}</p>
                        </div>
                    @endforeach
                    <div class="sm:col-span-2">
                        <label class="label-mono mb-2 block" for="address">Alamat lengkap</label>
                        <textarea id="address" name="address" class="input" rows="4" placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kode pos" autocomplete="street-address" required
                                  @error('address') aria-invalid="true" aria-describedby="address-err" @enderror>{{ $field('address', $user?->address) }}</textarea>
                        <p class="field-error" id="address-err" role="alert">{{ $errors->first('address') }}</p>
                    </div>
                </div>
            </section>

            <section aria-labelledby="h-kurir" class="border-t border-line pt-10">
                <h2 id="h-kurir" class="font-serif text-[24px] font-medium leading-8">Pilihan Kurir</h2>
                <x-shipping-picker class="mt-5" :weight="$weight" :destination-id="$user?->destination_id" :destination-label="$user?->destination_label" />
            </section>

            <section aria-labelledby="h-catatan" class="border-t border-line pt-10">
                <h2 id="h-catatan" class="font-serif text-[24px] font-medium leading-8">Catatan Pesanan <span class="font-sans text-[14px] font-normal text-ink-2">(opsional)</span></h2>
                <textarea name="notes" class="input mt-5" rows="3" maxlength="500" placeholder="Pesan untuk penjual" aria-label="Catatan pesanan">{{ old('notes') }}</textarea>
            </section>
        </div>

        <aside class="lg:sticky lg:top-24 lg:self-start" aria-label="Ringkasan pesanan">
            <div class="border border-line bg-surface p-6">
                <h2 class="label-mono">Ringkasan Pesanan</h2>
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($rows as $r)
                        <li class="flex gap-4 py-3">
                            <img src="{{ ($r->product->images->firstWhere('color', $r->item->variant->color) ?? $r->product->images->first())?->url ?? asset('img/placeholder-product.svg') }}" alt="" class="aspect-[4/5] w-14 shrink-0 bg-photo object-cover">
                            <div class="min-w-0 flex-1">
                                <p class="font-serif text-[14px] font-bold leading-5">{{ $r->product->name }}</p>
                                <p class="text-[12px] leading-4 text-ink-2">{{ $r->item->variant->color }} · {{ $r->item->variant->size }} · Qty {{ $r->item->qty }}</p>
                            </div>
                            <span class="price shrink-0 leading-5">{{ rupiah($r->line) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-4 space-y-3 border-t border-line pt-4 text-[16px] leading-6">
                    <div class="flex justify-between"><dt>Subtotal</dt><dd class="price !text-[16px]">{{ rupiah($totals->subtotal) }}</dd></div>
                    @if ($totals->discount)
                        <div class="flex justify-between text-success"><dt>Diskon voucher {{ $voucherCode }}</dt><dd class="price !text-[16px]">−{{ rupiah($totals->discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt>Ongkos kirim</dt><dd class="price !text-[16px]" x-text="shipping === null ? '—' : 'Rp ' + shipping.toLocaleString('id-ID')">—</dd></div>
                </dl>
                <div class="mt-4 flex items-baseline justify-between border-t border-line pt-4">
                    <span class="font-serif text-[18px] font-bold">Total</span>
                    <span class="price !text-[20px]" x-text="'Rp ' + ({{ $totals->total }} + (shipping ?? 0)).toLocaleString('id-ID')">{{ rupiah($totals->total) }}</span>
                </div>
                @if ($voucherProblem)
                    <p class="mt-3 text-[12px] leading-4 text-error">Voucher {{ $voucherCode }} tidak dipakai: {{ $voucherProblem }}</p>
                @endif
                <button type="submit" class="btn btn-primary mt-6 w-full disabled:cursor-not-allowed disabled:opacity-40" :disabled="shipping === null">Bayar Sekarang</button>
                <p class="mt-4 flex items-start gap-2 text-[12px] leading-4 text-ink-2"><svg class="mt-px size-4 shrink-0 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> Pembayaran diproses secara aman melalui Midtrans.</p>
            </div>
        </aside>
    </form>
</div>
@endsection
