@extends('admin.layout')

@section('title', $voucher->exists ? 'Ubah Voucher '.$voucher->code : 'Tambah Voucher')

@section('content')
<form method="POST" action="{{ $voucher->exists ? route('admin.voucher.update', $voucher) : route('admin.voucher.store') }}" class="grid max-w-2xl gap-x-5 border border-line bg-surface p-6 sm:grid-cols-2">
    @csrf
    @if ($voucher->exists) @method('PUT') @endif
    <x-admin.field label="Kode" name="code" :value="$voucher->code" required maxlength="50" class="sm:col-span-2" />
    <x-admin.field label="Jenis" name="type">
        <select id="f-type" name="type" class="input">
            <option value="percent" @selected(old('type', $voucher->type) === 'percent')>Persen (%)</option>
            <option value="fixed" @selected(old('type', $voucher->type) === 'fixed')>Nominal (Rp)</option>
        </select>
    </x-admin.field>
    <x-admin.field label="Nilai" name="value" type="number" min="1" :value="$voucher->value" required />
    <x-admin.field label="Minimal belanja (Rp)" name="min_subtotal" type="number" min="0" :value="$voucher->min_subtotal" />
    <x-admin.field label="Kuota (kosong = tak terbatas)" name="quota" type="number" min="1" :value="$voucher->quota" />
    <x-admin.field label="Mulai" name="starts_at" type="datetime-local" :value="$voucher->starts_at?->format('Y-m-d\TH:i')" />
    <x-admin.field label="Berakhir" name="ends_at" type="datetime-local" :value="$voucher->ends_at?->format('Y-m-d\TH:i')" />
    <x-admin.field label="Berlaku untuk" name="audience">
        <select id="f-audience" name="audience" class="input">
            @foreach (['all' => 'Semua pembeli', 'retail' => 'Eceran saja', 'reseller' => 'Reseller saja'] as $k => $l)<option value="{{ $k }}" @selected(old('audience', $voucher->audience) === $k)>{{ $l }}</option>@endforeach
        </select>
    </x-admin.field>
    <label class="flex items-center gap-2 self-center text-[14px]"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $voucher->is_active))> Aktif</label>
    <div class="mt-2 flex gap-3 sm:col-span-2"><button class="btn btn-primary btn-sm">Simpan</button><a href="{{ route('admin.voucher.index') }}" class="btn btn-secondary btn-sm">Batal</a></div>
</form>
@endsection
