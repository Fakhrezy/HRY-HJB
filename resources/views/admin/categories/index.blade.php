@extends('admin.layout')

@section('title', 'Kategori')

@section('content')
<div class="mb-4 flex justify-end"><a href="{{ route('admin.kategori.create') }}" class="btn btn-primary btn-sm">+ Kategori</a></div>
<x-admin.table>
    <x-slot:head><tr><th>Urutan</th><th>Nama</th><th>Slug</th><th>Produk</th><th>Status</th><th></th></tr></x-slot:head>
    @foreach ($parents as $parent)
        @foreach ([$parent, ...$all->where('parent_id', $parent->id)] as $c)
            <tr>
                <td class="font-mono">{{ $c->sort }}</td>
                <td @class(['font-medium' => ! $c->parent_id, 'pl-10' => $c->parent_id])>{{ $c->parent_id ? '— ' : '' }}{{ $c->name }}</td>
                <td class="font-mono text-ink-2">{{ $c->slug }}</td>
                <td>{{ $c->products_count }}</td>
                <td><x-admin.status-badge :status="$c->is_active ? 'active' : 'inactive'" /></td>
                <td class="whitespace-nowrap text-right">
                    <a href="{{ route('admin.kategori.edit', $c) }}" class="underline underline-offset-4">Ubah</a>
                    @unless ($c->products_count || $c->children_count)
                        <form method="POST" action="{{ route('admin.kategori.destroy', $c) }}" class="ml-3 inline">@csrf @method('DELETE')<button class="text-error underline underline-offset-4">Hapus</button></form>
                    @endunless
                </td>
            </tr>
        @endforeach
    @endforeach
</x-admin.table>
@endsection
