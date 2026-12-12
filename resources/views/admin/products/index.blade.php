@extends('admin.layout')

@section('title', 'Produk')

@section('content')
<div class="mb-4 flex justify-end"><a href="{{ route('admin.produk.create') }}" class="btn btn-primary btn-sm">+ Produk</a></div>
<x-admin.filter>
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama produk" class="input !h-10 max-w-xs" aria-label="Cari produk">
    <select name="brand" class="input !h-10 max-w-[200px]" aria-label="Brand">
        <option value="">Semua brand</option>
        @foreach ($brands as $b)<option value="{{ $b->id }}" @selected(request('brand') == $b->id)>{{ $b->name }}</option>@endforeach
    </select>
    <select name="kategori" class="input !h-10 max-w-[200px]" aria-label="Kategori">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c)
            <option value="{{ $c->id }}" @selected(request('kategori') == $c->id)>{{ $c->name }}</option>
            @foreach ($c->children as $k)<option value="{{ $k->id }}" @selected(request('kategori') == $k->id)>— {{ $k->name }}</option>@endforeach
        @endforeach
    </select>
</x-admin.filter>
<x-admin.table :paginator="$products" empty="Tidak ada produk.">
    <x-slot:head><tr><th>Produk</th><th>Brand</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th></tr></x-slot:head>
    @foreach ($products as $p)
        <tr>
            <td><a href="{{ route('admin.produk.edit', $p) }}" class="font-medium hover:text-accent">{{ $p->name }}</a></td>
            <td>{{ $p->brand->name }}</td>
            <td>{{ $p->category->name }}</td>
            <td class="price">{{ rupiah($p->price) }}</td>
            <td class="font-mono">{{ (int) $p->variants_sum_stock }}</td>
            <td><x-admin.status-badge :status="$p->is_active ? 'active' : 'inactive'" /></td>
        </tr>
    @endforeach
</x-admin.table>
@endsection
