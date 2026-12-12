@extends('layouts.shop')

@section('title', 'Pesanan '.$order->number)

@section('content')
<div class="mx-auto max-w-[960px] px-6 py-12 lg:px-16">
    <p class="eyebrow">Pesanan</p>
    <h1 class="mt-3 font-serif text-[32px] font-normal leading-10 tracking-[-0.01em] sm:text-[40px] sm:leading-[48px]">{{ $order->number }}</h1>
    <p class="mt-3 font-mono text-[13px] uppercase tracking-[0.08em]">
        Status: <span @class(['text-success' => in_array($order->status, ['paid', 'processing', 'shipped', 'completed']), 'text-error' => in_array($order->status, ['cancelled', 'rejected', 'expired'])])>{{ $order->statusLabel() }}</span>
    </p>

    @if (session('status'))
        <p class="mt-6 bg-success-subtle px-4 py-3 text-[14px] leading-5 text-success" role="status">{{ session('status') }}</p>
    @endif
    @error('payment')
        <p class="mt-6 bg-error/10 px-4 py-3 text-[14px] leading-5 text-error" role="alert">{{ $message }}</p>
    @enderror

    @if ($order->canPay())
        <div class="mt-8 border border-line bg-surface p-6">
            <p class="text-[16px] leading-6">Selesaikan pembayaran sebelum <strong>{{ $order->payment_expires_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</strong>. Stok sudah kami simpan untuk Anda sampai batas itu.</p>
            <a href="{{ $order->payment_url }}" class="btn btn-primary mt-6">Bayar sekarang</a>
            <p class="mt-3 text-[12px] leading-4 text-ink-2">Virtual Account bank, QRIS (termasuk DANA, OVO, LinkAja), atau ShopeePay melalui Midtrans.</p>
        </div>
    @elseif ($order->status === 'awaiting_confirmation')
        <p class="mt-8 border border-line bg-surface p-6 text-[16px] leading-6">Pesanan sedang dicek admin. Setelah dikonfirmasi, link pembayaran (berlaku 24 jam) dikirim lewat WhatsApp dan email.</p>
    @elseif ($order->status === 'pending_payment')
        <p class="mt-8 text-[16px] leading-6 text-ink-2">Batas pembayaran sudah lewat. Status akan diperbarui otomatis.</p>
    @endif

    <div class="mt-10 grid gap-10 md:grid-cols-2">
        <section>
            <h2 class="label-mono">Pengiriman</h2>
            <p class="mt-3 text-[16px] leading-6">{{ $order->recipient_name }} · {{ $order->phone }}</p>
            <p class="mt-1 text-[14px] leading-5 text-ink-2">{{ $order->address }}<br>{{ $order->destination_label }}</p>
            <p class="mt-3 text-[14px] leading-5">{{ $order->courier_name }} {{ $order->courier_service }}@if ($order->shipping_etd) · {{ $order->shipping_etd }}@endif</p>
            @if ($order->tracking_number)
                <p class="mt-1 font-mono text-[14px]">Resi: {{ $order->tracking_number }}</p>
            @endif
        </section>
        <section>
            <h2 class="label-mono">Rincian</h2>
            <ul class="mt-3 divide-y divide-line border-y border-line">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-4 py-3 text-[14px] leading-5">
                        <span>{{ $item->product_name }} <span class="text-ink-2">· {{ $item->color }} · {{ $item->size }} × {{ $item->qty }}</span></span>
                        <span class="price shrink-0">{{ rupiah($item->line_total) }}</span>
                    </li>
                @endforeach
            </ul>
            <dl class="mt-4 space-y-2 text-[14px] leading-5">
                <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ rupiah($order->subtotal) }}</dd></div>
                @if ($order->discount)
                    <div class="flex justify-between text-success"><dt>Diskon {{ $order->voucher_code }}</dt><dd>−{{ rupiah($order->discount) }}</dd></div>
                @endif
                <div class="flex justify-between"><dt>Ongkos kirim</dt><dd>{{ rupiah($order->shipping_cost) }}</dd></div>
                <div class="flex justify-between border-t border-line pt-3 text-[16px] font-medium"><dt>Total</dt><dd>{{ rupiah($order->total) }}</dd></div>
            </dl>
        </section>
    </div>
</div>
@endsection
