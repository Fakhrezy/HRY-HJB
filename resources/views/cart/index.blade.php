@extends('layouts.shop')

@section('title', 'Keranjang')

@section('content')
<div class="mx-auto max-w-[1440px] px-6 lg:px-16">
    <div class="flex items-baseline gap-4 border-b border-line pb-8 pt-12">
        <h1 class="font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">Keranjang Belanja</h1>
        @if ($rows->isNotEmpty())
            <span class="font-mono text-[13px] text-ink-2">{{ $rows->count() }} item</span>
        @endif
    </div>

    @if (session('status'))
        <p class="mt-6 bg-success-subtle px-4 py-3 text-[14px] leading-5 text-success" role="status">{{ session('status') }}</p>
    @endif
    @error('qty')
        <p class="mt-6 bg-error/10 px-4 py-3 text-[14px] leading-5 text-error" role="alert">{{ $message }}</p>
    @enderror

    <div class="grid gap-12 py-10 lg:grid-cols-[1fr_380px]">
        <section aria-label="Isi keranjang">
            @forelse ($rows as $r)
                @php $url = route('product.show', $r->product); @endphp
                <div @class(['grid grid-cols-[88px_1fr_auto] gap-4 border-b border-line py-6 sm:grid-cols-[96px_1fr_auto] sm:gap-6', 'border-t' => $loop->first])>
                    <a href="{{ $url }}" class="block bg-photo" tabindex="-1" aria-hidden="true">
                        <img src="{{ ($r->product->images->firstWhere('color', $r->item->variant->color) ?? $r->product->images->first())?->url ?? asset('img/placeholder-product.svg') }}" alt="" class="aspect-[4/5] w-full object-cover">
                    </a>
                    <div class="min-w-0">
                        <h2 class="font-serif text-[16px] font-bold leading-6"><a href="{{ $url }}" class="hover:text-accent">{{ $r->product->name }}</a></h2>
                        <p class="mt-1 text-[14px] leading-5 text-ink-2">Ukuran: {{ $r->item->variant->size }} · Warna: {{ $r->item->variant->color }}</p>
                        @if ($r->problem)
                            <p class="mt-1 label-mono text-error">{{ $r->problem }}</p>
                        @endif
                        <div class="mt-4 flex flex-wrap items-center gap-4">
                            <form method="POST" action="{{ route('cart.update', $r->item) }}" class="stepper">
                                @csrf @method('PATCH')
                                <button type="submit" name="qty" value="{{ max(1, min($r->item->qty - 1, $r->stock)) }}" aria-label="Kurangi jumlah" @disabled($r->item->qty <= 1)>−</button>
                                <span class="qty" aria-live="polite">{{ $r->item->qty }}</span>
                                <button type="submit" name="qty" value="{{ $r->item->qty + 1 }}" aria-label="Tambah jumlah" @disabled($r->item->qty >= $r->stock)>+</button>
                            </form>
                            <form method="POST" action="{{ route('cart.destroy', $r->item) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-[14px] leading-5 text-ink-2 link-underline">Hapus</button>
                            </form>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="price leading-6">{{ rupiah($r->line) }}</p>
                        @if ($r->item->qty > 1)
                            <p class="mt-1 text-[12px] leading-4 text-ink-2">{{ rupiah($r->unit) }} / pcs</p>
                        @endif
                    </div>
                </div>
            @empty
                <div class="border-t border-line py-16 text-center">
                    <p class="font-serif text-[24px] leading-8">Keranjang Anda masih kosong.</p>
                    <a href="{{ route('catalog') }}" class="btn btn-primary mt-6">Mulai Belanja</a>
                </div>
            @endforelse
            <a href="{{ route('catalog') }}" class="link-underline mt-8 inline-flex items-center gap-2 text-[14px] leading-5"><svg class="size-4 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg> Lanjut belanja</a>
        </section>

        <aside class="lg:sticky lg:top-24 lg:self-start" aria-label="Ringkasan pesanan">
            <div class="border border-line bg-surface p-6">
                <h2 class="label-mono">Ringkasan Pesanan</h2>
                @if ($voucherCode)
                    <div class="mt-5 flex items-center justify-between gap-3 border border-line px-4 py-3">
                        <span class="font-mono text-[14px]">{{ $voucherCode }}</span>
                        <form method="POST" action="{{ route('voucher.destroy') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-[14px] leading-5 text-ink-2 link-underline">Hapus</button>
                        </form>
                    </div>
                    <p @class(['mt-2 text-[14px] leading-5', 'text-error' => $voucherProblem, 'text-success' => ! $voucherProblem]) role="status">
                        {{ $voucherProblem ?? "Voucher {$voucherCode} diterapkan." }}
                    </p>
                @elseif ($rows->isNotEmpty())
                    <form method="POST" action="{{ route('voucher.store') }}" class="mt-5 flex" novalidate>
                        @csrf
                        <input name="code" class="input" type="text" value="{{ old('code') }}" placeholder="Masukkan kode voucher" aria-label="Kode voucher" autocomplete="off" @error('code') aria-invalid="true" @enderror>
                        <button type="submit" class="btn btn-primary shrink-0 !px-5">Terapkan</button>
                    </form>
                    @error('code')
                        <p class="mt-2 text-[14px] leading-5 text-error" role="alert">{{ $message }}</p>
                    @enderror
                @endif
                <dl class="mt-6 space-y-3 text-[16px] leading-6">
                    <div class="flex justify-between"><dt>Subtotal</dt><dd class="price !text-[16px]">{{ rupiah($totals->subtotal) }}</dd></div>
                    @if ($totals->discount)
                        <div class="flex justify-between text-success"><dt>Diskon voucher</dt><dd class="price !text-[16px]">−{{ rupiah($totals->discount) }}</dd></div>
                    @endif
                </dl>
                <div class="mt-4 flex items-baseline justify-between border-t border-line pt-4">
                    <span class="font-serif text-[18px] font-bold">Total</span>
                    <span class="price !text-[20px] !font-medium">{{ rupiah($totals->total) }}</span>
                </div>
                <p class="mt-3 text-[12px] leading-4 text-ink-2">Ongkos kirim dipilih di langkah berikutnya.</p>
                @if ($canCheckout)
                    <a href="{{ route('checkout.create') }}" class="btn btn-primary mt-6 w-full">Lanjut ke Checkout</a>
                @else
                    <button type="button" class="btn btn-primary mt-6 w-full cursor-not-allowed opacity-40" disabled>Lanjut ke Checkout</button>
                @endif
            </div>
        </aside>
    </div>
</div>
@endsection
