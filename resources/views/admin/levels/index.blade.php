@extends('admin.layout')

@section('title', 'Level Reseller')

@section('content')
<div class="mb-4 flex justify-end"><a href="{{ route('admin.level-reseller.create') }}" class="btn btn-primary btn-sm">+ Level</a></div>
<div class="max-w-3xl">
<x-admin.table>
    <x-slot:head><tr><th>Urutan</th><th>Nama</th><th class="text-right">Diskon</th><th class="text-right">Reseller</th><th></th></tr></x-slot:head>
    @foreach ($levels as $l)
        <tr>
            <td class="font-mono">{{ $l->sort }}</td>
            <td class="font-medium">{{ $l->name }}</td>
            <td class="text-right font-mono">{{ (float) $l->discount_percent }}%</td>
            <td class="text-right font-mono">{{ $used[$l->id] ?? 0 }}</td>
            <td class="whitespace-nowrap text-right">
                <a href="{{ route('admin.level-reseller.edit', $l) }}" class="underline underline-offset-4">Ubah</a>
                @unless ($used[$l->id] ?? 0)
                    <form method="POST" action="{{ route('admin.level-reseller.destroy', $l) }}" class="ml-3 inline">@csrf @method('DELETE')<button class="text-error underline underline-offset-4">Hapus</button></form>
                @endunless
            </td>
        </tr>
    @endforeach
</x-admin.table>
</div>
@endsection
