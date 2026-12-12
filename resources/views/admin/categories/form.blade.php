@extends('admin.layout')

@section('title', $category->exists ? 'Ubah Kategori' : 'Tambah Kategori')

@section('content')
<form method="POST" action="{{ $category->exists ? route('admin.kategori.update', $category) : route('admin.kategori.store') }}" class="max-w-xl border border-line bg-surface p-6">
    @csrf
    @if ($category->exists) @method('PUT') @endif
    <x-admin.field label="Nama" name="name" :value="$category->name" required />
    <x-admin.field label="Slug" name="slug" :value="$category->slug" hint="Kosongkan untuk dibuat dari nama." />
    <x-admin.field label="Induk" name="parent_id">
        <select id="f-parent_id" name="parent_id" class="input">
            <option value="">— Kategori utama —</option>
            @foreach ($parents as $p)
                <option value="{{ $p->id }}" @selected(old('parent_id', $category->parent_id) == $p->id)>{{ $p->name }}</option>
            @endforeach
        </select>
    </x-admin.field>
    <x-admin.field label="Urutan" name="sort" type="number" :value="$category->sort" min="0" />
    <label class="flex items-center gap-2 text-[14px]"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))> Aktif</label>
    <div class="mt-6 flex gap-3"><button class="btn btn-primary btn-sm">Simpan</button><a href="{{ route('admin.kategori.index') }}" class="btn btn-secondary btn-sm">Batal</a></div>
</form>
@endsection
