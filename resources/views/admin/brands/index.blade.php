@extends('admin.layout')

@section('title', 'Brand')

@section('content')
<div class="mb-4 flex justify-end"><a href="{{ route('admin.brand.create') }}" class="btn btn-primary btn-sm">+ Brand</a></div>
<x-admin.table>
    <x-slot:head><tr><th>Urutan</th><th>Nama</th><th>Slug</th><th>Produk</th><th>Status</th><th></th></tr></x-slot:head>
    @foreach ($brands as $b)
        <tr>
            <td class="font-mono">{{ $b->sort }}</td>
            <td class="font-medium">{{ $b->name }}</td>
            <td class="font-mono text-ink-2">{{ $b->slug }}</td>
            <td>{{ $b->products_count }}</td>
            <td><x-admin.status-badge :status="$b->is_active ? 'active' : 'inactive'" /></td>
            <td class="whitespace-nowrap text-right">
                <a href="{{ route('admin.brand.edit', $b) }}" class="underline underline-offset-4">Ubah</a>
                @unless ($b->products_count)
                    <form method="POST" action="{{ route('admin.brand.destroy', $b) }}" class="ml-3 inline">@csrf @method('DELETE')<button class="text-error underline underline-offset-4">Hapus</button></form>
                @endunless
            </td>
        </tr>
    @endforeach
</x-admin.table>
@endsection
