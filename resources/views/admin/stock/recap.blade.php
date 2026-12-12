@extends('admin.layout')

@section('title', 'Rekap Barang Keluar')

@section('content')
<x-admin.filter>
    <label class="text-[12px]">Dari<input type="date" name="dari" value="{{ $from->toDateString() }}" class="input !h-10"></label>
    <label class="text-[12px]">Sampai<input type="date" name="sampai" value="{{ $to->toDateString() }}" class="input !h-10"></label>
</x-admin.filter>
<div class="max-w-xl">
    <x-admin.table>
        <x-slot:head><tr><th>Kanal</th><th class="text-right">Pcs</th></tr></x-slot:head>
        @foreach ($rows as $label => $pcs)
            <tr><td>{{ $label }}</td><td class="text-right font-mono">{{ $pcs }}</td></tr>
        @endforeach
        <tr class="font-medium"><td>Total</td><td class="text-right font-mono">{{ array_sum($rows) }}</td></tr>
    </x-admin.table>
    <p class="mt-2 text-[12px] text-ink-2">Website dihitung dari stok yang ditahan order, dikurangi stok yang kembali karena order batal/kedaluwarsa.</p>
</div>
@endsection
