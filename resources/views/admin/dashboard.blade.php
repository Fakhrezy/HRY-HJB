@extends('admin.layout')

@section('title', 'Dasbor')

@section('content')
@php
    $card = 'block border border-line bg-surface p-5 hover:border-ink';
@endphp
<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    <a href="{{ url('/admin/pesanan?status=awaiting_confirmation') }}" @class([$card, '!border-accent' => $awaiting->isNotEmpty()])>
        <p class="label-mono text-ink-2">Order mitra menunggu</p>
        <p class="mt-2 font-serif text-[32px]">{{ $awaiting->count() }}</p>
    </a>
    <a href="{{ url('/admin/pesanan?status=paid') }}" class="{{ $card }}">
        <p class="label-mono text-ink-2">Dibayar, belum dikirim</p>
        <p class="mt-2 font-serif text-[32px]">{{ $toShip->count() }}</p>
    </a>
    <a href="{{ url('/admin/pesanan?status=pending_payment') }}" class="{{ $card }}">
        <p class="label-mono text-ink-2">Menunggu bayar</p>
        <p class="mt-2 font-serif text-[32px]">{{ $pendingCount }}</p>
        <p class="text-[12px] text-ink-2">{{ $heldQty }} pcs stok tertahan</p>
    </a>
    <a href="{{ url('/admin/reseller?status=pending') }}" class="{{ $card }}">
        <p class="label-mono text-ink-2">Reseller pending</p>
        <p class="mt-2 font-serif text-[32px]">{{ $resellersPending }}</p>
    </a>
    <div class="{{ $card }} col-span-2 hover:border-line">
        <p class="label-mono text-ink-2">Omzet</p>
        <p class="mt-2 text-[14px]">Hari ini <span class="price !text-[20px]">{{ rupiah($revenueToday) }}</span></p>
        <p class="mt-1 text-[14px]">Bulan ini <span class="price !text-[20px]">{{ rupiah($revenueMonth) }}</span></p>
    </div>
</div>

<div class="mt-8 grid gap-8 xl:grid-cols-2">
    <section>
        <h2 class="label-mono mb-3">Order mitra menunggu konfirmasi</h2>
        <x-admin.table empty="Tidak ada order menunggu.">
            <x-slot:head><tr><th>Nomor</th><th>Mitra</th><th>Pcs</th><th>Masuk</th></tr></x-slot:head>
            @foreach ($awaiting as $o)
                <tr>
                    <td><a href="{{ url('/admin/pesanan/'.$o->id) }}" class="font-mono hover:text-accent">{{ $o->number }}</a></td>
                    <td>{{ $o->recipient_name }}</td>
                    <td>{{ $o->items_sum_qty }}</td>
                    <td class="text-ink-2">{{ $o->created_at->diffForHumans() }}</td>
                </tr>
            @endforeach
        </x-admin.table>
    </section>

    <section>
        <h2 class="label-mono mb-3">Dibayar, belum dikirim</h2>
        <x-admin.table empty="Semua pesanan sudah dikirim.">
            <x-slot:head><tr><th>Nomor</th><th>Penerima</th><th>Kurir</th><th>Dibayar</th></tr></x-slot:head>
            @foreach ($toShip as $o)
                <tr>
                    <td><a href="{{ url('/admin/pesanan/'.$o->id) }}" class="font-mono hover:text-accent">{{ $o->number }}</a></td>
                    <td>{{ $o->recipient_name }}</td>
                    <td>{{ $o->courier_name }} {{ $o->courier_service }}</td>
                    <td class="text-ink-2">{{ $o->paid_at?->diffForHumans() }}</td>
                </tr>
            @endforeach
        </x-admin.table>
    </section>

    <section>
        <h2 class="label-mono mb-3">Stok menipis (&lt; {{ $threshold }})</h2>
        <x-admin.table empty="Tidak ada stok menipis.">
            <x-slot:head><tr><th>Produk</th><th>Varian</th><th>Stok</th></tr></x-slot:head>
            @foreach ($lowStock as $v)
                <tr>
                    <td>{{ $v->product->name }}</td>
                    <td>{{ $v->color }} / {{ $v->size }}</td>
                    <td @class(['font-mono', 'text-error' => $v->stock === 0])>{{ $v->stock }}</td>
                </tr>
            @endforeach
        </x-admin.table>
    </section>

    <section>
        <h2 class="label-mono mb-3">Varian paling diminta</h2>
        <x-admin.table empty="Belum ada permintaan restock.">
            <x-slot:head><tr><th>Produk</th><th>Varian</th><th>Peminat</th></tr></x-slot:head>
            @foreach ($mostRequested as $r)
                <tr>
                    <td>{{ $r->variant?->product->name }}</td>
                    <td>{{ $r->variant?->color }} / {{ $r->variant?->size }}</td>
                    <td class="font-mono">{{ $r->total }}</td>
                </tr>
            @endforeach
        </x-admin.table>
    </section>
</div>
@endsection
