@extends('admin.layout')

@section('title', $brand->exists ? 'Ubah Brand' : 'Tambah Brand')

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $brand->exists ? route('admin.brand.update', $brand) : route('admin.brand.store') }}" class="max-w-xl border border-line bg-surface p-6">
    @csrf
    @if ($brand->exists) @method('PUT') @endif
    <x-admin.field label="Nama" name="name" :value="$brand->name" required />
    <x-admin.field label="Slug" name="slug" :value="$brand->slug" hint="Kosongkan untuk dibuat dari nama." />
    <x-admin.field label="Urutan" name="sort" type="number" :value="$brand->sort" min="0" />
    <x-admin.field label="Logo" name="logo">
        @if ($brand->logo)<img src="{{ Storage::disk('public')->url($brand->logo) }}" alt="" class="mb-2 h-12">@endif
        <input id="f-logo" type="file" name="logo" accept="image/*" class="block text-[14px]">
    </x-admin.field>
    <label class="flex items-center gap-2 text-[14px]"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active))> Aktif</label>
    <div class="mt-6 flex gap-3"><button class="btn btn-primary btn-sm">Simpan</button><a href="{{ route('admin.brand.index') }}" class="btn btn-secondary btn-sm">Batal</a></div>
</form>
@endsection
