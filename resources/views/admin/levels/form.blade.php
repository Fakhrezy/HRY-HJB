@extends('admin.layout')

@section('title', $level->exists ? 'Ubah Level' : 'Tambah Level')

@section('content')
<form method="POST" action="{{ $level->exists ? route('admin.level-reseller.update', $level) : route('admin.level-reseller.store') }}" class="max-w-md border border-line bg-surface p-6">
    @csrf
    @if ($level->exists) @method('PUT') @endif
    <x-admin.field label="Nama level" name="name" :value="$level->name" required maxlength="50" />
    <x-admin.field label="Diskon dari harga eceran (%)" name="discount_percent" type="number" step="0.01" min="0" max="90" :value="$level->exists ? (float) $level->discount_percent : null" required />
    <x-admin.field label="Urutan" name="sort" type="number" min="0" :value="$level->sort" />
    <div class="mt-2 flex gap-3"><button class="btn btn-primary btn-sm">Simpan</button><a href="{{ route('admin.level-reseller.index') }}" class="btn btn-secondary btn-sm">Batal</a></div>
</form>
@endsection
