@extends('admin.layout')

@section('title', 'Stock Opname')

@section('content')
<p class="mb-4 max-w-3xl text-[14px] text-ink-2">Isi stok fisik hasil hitung. Varian yang dikosongkan tidak diubah. Selisih dengan stok sistem dicatat di riwayat sebagai "Stock opname".</p>
<x-admin.filter>
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari produk" class="input !h-10 max-w-xs" aria-label="Cari produk">
    <select name="brand" class="input !h-10 max-w-[180px]" aria-label="Brand">
        <option value="">Semua brand</option>
        @foreach ($brands as $b)<option value="{{ $b->id }}" @selected(request('brand') == $b->id)>{{ $b->name }}</option>@endforeach
    </select>
</x-admin.filter>
<form method="POST" action="{{ route('admin.stock.opname') }}">
    @csrf
    <x-admin.table :paginator="$products" empty="Tidak ada produk.">
        <x-slot:head><tr><th>Produk</th><th>Varian</th><th class="text-right">Stok sistem</th><th>Stok fisik</th></tr></x-slot:head>
        @foreach ($products as $p)
            @foreach ($p->variants as $v)
                <tr>
                    <td>{{ $loop->first ? $p->name : '' }}</td>
                    <td>{{ $v->color }} / {{ $v->size }}</td>
                    <td class="text-right font-mono">{{ $v->stock }}</td>
                    <td class="w-32"><input type="number" min="0" inputmode="numeric" name="count[{{ $v->id }}]" value="{{ old('count.'.$v->id) }}" class="input !h-10 text-right" aria-label="Stok fisik {{ $p->name }} {{ $v->color }} {{ $v->size }}"></td>
                </tr>
            @endforeach
        @endforeach
    </x-admin.table>
    <div class="mt-4 flex flex-wrap items-end gap-3">
        <x-admin.field label="Catatan (opsional)" name="note" class="min-w-64 flex-1" maxlength="255" />
        <button class="btn btn-primary mb-6">Simpan Opname</button>
    </div>
</form>
@endsection
