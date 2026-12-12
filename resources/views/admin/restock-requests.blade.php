@extends('admin.layout')

@section('title', 'Permintaan Restock')

@section('content')
<p class="mb-4 text-[14px] text-ink-2">Peminat "Kabari saya" yang belum dikabari. Mereka otomatis menerima WA saat stok varian masuk lagi.</p>
<x-admin.table :paginator="$requests" empty="Belum ada permintaan restock.">
    <x-slot:head><tr><th>Produk</th><th>Varian</th><th class="text-right">Stok</th><th class="text-right">Peminat</th><th>Sejak</th></tr></x-slot:head>
    @foreach ($requests as $r)
        <tr>
            <td>{{ $r->variant?->product->name }}</td>
            <td>{{ $r->variant?->color }} / {{ $r->variant?->size }}</td>
            <td class="text-right font-mono">{{ $r->variant?->stock }}</td>
            <td class="text-right font-mono">{{ $r->total }}</td>
            <td class="text-ink-2">{{ \Illuminate\Support\Carbon::parse($r->first_at)->timezone('Asia/Jakarta')->format('d/m/Y') }}</td>
        </tr>
    @endforeach
</x-admin.table>
@endsection
