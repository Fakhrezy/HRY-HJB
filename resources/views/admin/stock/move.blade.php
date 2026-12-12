@extends('admin.layout')

@section('title', $direction === 'masuk' ? 'Barang Masuk' : 'Barang Keluar')

@php
    $rows = old('rows', [['variant_id' => '', 'qty' => 1]]);
@endphp

@section('content')
<form method="POST" action="{{ route('admin.stock.move', $direction) }}" class="max-w-3xl space-y-6">
    @csrf
    <div class="border border-line bg-surface p-5">
        <x-admin.field :label="$direction === 'masuk' ? 'Alasan' : 'Kanal / alasan'" name="reason">
            <div class="flex flex-wrap gap-2">
                @foreach ($reasons as $r)
                    <label class="cursor-pointer rounded-full border border-line-strong px-4 py-2 text-[14px] has-[:checked]:border-ink has-[:checked]:bg-ink has-[:checked]:text-canvas">
                        <input type="radio" name="reason" value="{{ $r }}" class="sr-only" @checked(old('reason', $reasons[0]) === $r)> {{ \App\Support\Stock::LABELS[$r] }}
                    </label>
                @endforeach
            </div>
        </x-admin.field>
        <x-admin.field label="Catatan (opsional)" name="note" placeholder="mis. no. pesanan Shopee / nama pembeli WA" maxlength="255" />
    </div>

    <div>
        <h2 class="label-mono mb-3">Barang</h2>
        @error('rows')<p class="mb-3 bg-error/10 px-4 py-3 text-[14px] text-error" role="alert">{{ $message }}</p>@enderror
        <x-admin.variant-rows :rows="$rows" :blank="['variant_id' => '', 'qty' => 1]" add-label="Tambah barang">
            <label class="min-w-0 flex-1 basis-64 text-[12px]">Varian
                <select class="input !h-11" :name="`rows[${i}][variant_id]`" x-model="row.variant_id" required>
                    <option value="">Pilih produk · warna / ukuran</option>
                    @foreach ($products as $p)
                        <optgroup label="{{ $p->name }}">
                            @foreach ($p->variants as $v)<option value="{{ $v->id }}">{{ $v->color }} / {{ $v->size }} (stok {{ $v->stock }})</option>@endforeach
                        </optgroup>
                    @endforeach
                </select>
            </label>
            <label class="text-[12px]">Jumlah<input type="number" min="1" inputmode="numeric" class="input !h-11 w-24" :name="`rows[${i}][qty]`" x-model="row.qty" required></label>
        </x-admin.variant-rows>
    </div>

    <button class="btn btn-primary w-full sm:w-auto">{{ $direction === 'masuk' ? 'Catat Barang Masuk' : 'Catat Barang Keluar' }}</button>
</form>
@endsection
