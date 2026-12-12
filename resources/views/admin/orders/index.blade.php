@extends('admin.layout')

@section('title', 'Pesanan')

@section('content')
<x-admin.filter>
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Nomor / nama penerima" class="input !h-10 max-w-xs" aria-label="Cari pesanan">
    <select name="jenis" class="input !h-10 max-w-[180px]" aria-label="Jenis">
        <option value="">Semua jenis</option>
        <option value="retail" @selected(request('jenis') === 'retail')>Eceran</option>
        <option value="reseller_quick" @selected(request('jenis') === 'reseller_quick')>Order cepat mitra</option>
    </select>
    <select name="status" class="input !h-10 max-w-[220px]" aria-label="Status">
        <option value="">Semua status</option>
        @foreach (\App\Models\Order::STATUS_LABELS as $key => $label)
            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $key === 'paid' ? 'Dibayar (belum dikirim)' : $label }}</option>
        @endforeach
    </select>
</x-admin.filter>
<x-admin.table :paginator="$orders" empty="Tidak ada pesanan.">
    <x-slot:head><tr><th>Nomor</th><th>Tanggal</th><th>Jenis</th><th>Penerima</th><th class="text-right">Pcs</th><th class="text-right">Total</th><th>Status</th></tr></x-slot:head>
    @foreach ($orders as $o)
        <tr>
            <td><a href="{{ route('admin.orders.show', $o) }}" class="font-mono hover:text-accent">{{ $o->number }}</a></td>
            <td class="whitespace-nowrap text-ink-2">{{ $o->created_at->timezone('Asia/Jakarta')->format('d/m/y H:i') }}</td>
            <td>{{ $o->type === 'reseller_quick' ? 'Mitra' : 'Eceran' }}</td>
            <td>{{ $o->recipient_name }}</td>
            <td class="text-right font-mono">{{ $o->items_sum_qty }}</td>
            <td class="price text-right">{{ rupiah($o->total) }}</td>
            <td><x-admin.status-badge :status="$o->status" /></td>
        </tr>
    @endforeach
</x-admin.table>
@endsection
