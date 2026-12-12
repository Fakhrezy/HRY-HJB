@extends('layouts.shop')

@section('title', 'Pesanan Saya')

@section('content')
<div class="mx-auto max-w-[1056px] px-6 pb-16 lg:px-16">
    <div class="border-b border-line pb-8 pt-12">
        <h1 class="font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">Pesanan Saya</h1>
    </div>

    @forelse ($orders as $order)
        <div class="flex flex-wrap items-center gap-x-6 gap-y-3 border-b border-line py-5">
            <div class="min-w-0 flex-1">
                <a href="{{ route('orders.show', $order) }}" class="font-mono text-[14px] hover:text-accent">{{ $order->number }}</a>
                <p class="mt-1 text-[14px] leading-5 text-ink-2">
                    {{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}
                    · {{ $order->type === 'reseller_quick' ? 'Order Cepat' : 'Eceran' }}
                    · {{ $order->items_sum_qty }} pcs
                </p>
            </div>
            <span @class(['text-[14px] leading-5', 'text-success' => in_array($order->status, ['paid', 'processing', 'shipped', 'completed']), 'text-error' => in_array($order->status, ['cancelled', 'rejected', 'expired'])])>{{ $order->statusLabel() }}</span>
            <span class="price w-32 text-right">{{ rupiah($order->total) }}</span>
            @if ($order->canPay())
                <a href="{{ $order->payment_url }}" class="btn btn-primary !px-5 !py-2">Bayar</a>
            @endif
        </div>
    @empty
        <p class="py-10 text-ink-2">Belum ada pesanan. <a href="{{ route('catalog') }}" class="link-underline text-ink">Mulai belanja</a></p>
    @endforelse

    <div class="mt-8">{{ $orders->links() }}</div>
</div>
@endsection
