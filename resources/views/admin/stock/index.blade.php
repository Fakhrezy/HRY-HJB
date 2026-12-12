@extends('admin.layout')

@section('title', 'Stok')

@section('content')
<div class="mb-4 flex flex-wrap justify-end gap-2">
    <a href="{{ route('admin.stock.history') }}" class="btn btn-secondary btn-sm">Riwayat</a>
    <a href="{{ route('admin.stock.move', 'masuk') }}" class="btn btn-secondary btn-sm">+ Barang Masuk</a>
    <a href="{{ route('admin.stock.move', 'keluar') }}" class="btn btn-primary btn-sm">− Barang Keluar</a>
</div>
<x-admin.filter>
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari produk" class="input !h-10 max-w-xs" aria-label="Cari produk">
    <select name="brand" class="input !h-10 max-w-[180px]" aria-label="Brand">
        <option value="">Semua brand</option>
        @foreach ($brands as $b)<option value="{{ $b->id }}" @selected(request('brand') == $b->id)>{{ $b->name }}</option>@endforeach
    </select>
    <select name="kategori" class="input !h-10 max-w-[180px]" aria-label="Kategori">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c)
            <option value="{{ $c->id }}" @selected(request('kategori') == $c->id)>{{ $c->name }}</option>
            @foreach ($c->children as $k)<option value="{{ $k->id }}" @selected(request('kategori') == $k->id)>— {{ $k->name }}</option>@endforeach
        @endforeach
    </select>
    <label class="flex h-10 items-center gap-2 text-[14px]"><input type="checkbox" name="menipis" value="1" @checked(request('menipis'))> Menipis (&lt; {{ $threshold }})</label>
</x-admin.filter>
<x-admin.table :paginator="$variants" empty="Tidak ada varian.">
    <x-slot:head><tr><th>Produk</th><th>Brand</th><th>Varian</th><th>SKU</th><th class="text-right">Stok</th><th></th></tr></x-slot:head>
    @foreach ($variants as $v)
        <tr>
            <td>{{ $v->product->name }}</td>
            <td class="text-ink-2">{{ $v->product->brand->name }}</td>
            <td>{{ $v->color }} / {{ $v->size }}</td>
            <td class="font-mono text-[12px] text-ink-2">{{ $v->sku }}</td>
            <td @class(['text-right font-mono', 'text-error' => $v->stock < $threshold])>{{ $v->stock }}</td>
            <td class="text-right"><a href="{{ route('admin.stock.history', ['varian' => $v->id]) }}" class="underline underline-offset-4">Riwayat</a></td>
        </tr>
    @endforeach
</x-admin.table>
@endsection
