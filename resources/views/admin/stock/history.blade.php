@extends('admin.layout')

@section('title', 'Riwayat Stok')

@section('content')
<x-admin.filter>
    @if ($variant)
        <input type="hidden" name="varian" value="{{ $variant->id }}">
        <span class="flex h-10 items-center bg-warm px-3 text-[14px]">{{ $variant->product->name }} · {{ $variant->color }}/{{ $variant->size }}</span>
    @endif
    <select name="alasan" class="input !h-10 max-w-[220px]" aria-label="Alasan">
        <option value="">Semua alasan</option>
        @foreach (\App\Support\Stock::LABELS as $key => $label)<option value="{{ $key }}" @selected(request('alasan') === $key)>{{ $label }}</option>@endforeach
    </select>
    <label class="text-[12px]">Dari<input type="date" name="dari" value="{{ request('dari') }}" class="input !h-10"></label>
    <label class="text-[12px]">Sampai<input type="date" name="sampai" value="{{ request('sampai') }}" class="input !h-10"></label>
</x-admin.filter>
<x-admin.table :paginator="$movements" empty="Belum ada pergerakan stok.">
    <x-slot:head><tr><th>Waktu</th><th>Produk</th><th>Varian</th><th class="text-right">Jumlah</th><th class="text-right">Stok</th><th>Alasan</th><th>Ref / catatan</th><th>Oleh</th></tr></x-slot:head>
    @foreach ($movements as $m)
        <tr>
            <td class="whitespace-nowrap text-ink-2">{{ $m->created_at->timezone('Asia/Jakarta')->format('d/m/y H:i') }}</td>
            <td>{{ $m->variant?->product->name }}</td>
            <td>{{ $m->variant?->color }} / {{ $m->variant?->size }}</td>
            <td @class(['text-right font-mono', 'text-success' => $m->qty > 0, 'text-error' => $m->qty < 0])>{{ $m->qty > 0 ? '+' : '' }}{{ $m->qty }}</td>
            <td class="text-right font-mono">{{ $m->stock_after }}</td>
            <td>{{ \App\Support\Stock::LABELS[$m->reason] ?? $m->reason }}</td>
            <td class="text-ink-2">@if ($m->order_id)<a href="{{ url('/admin/pesanan/'.$m->order_id) }}" class="underline">Order #{{ $m->order_id }}</a> @endif{{ $m->note }}</td>
            <td class="text-ink-2">{{ $m->user?->name ?? 'Sistem' }}</td>
        </tr>
    @endforeach
</x-admin.table>
@endsection
