{{--
    Baris dinamis (tambah/hapus). Slot = isi satu baris, memakai `row` dan `i` dari Alpine, mis.
    <input :name="`variants[${i}][color]`" x-model="row.color">.
    rows = data awal (array of array); blank = bentuk baris kosong yang ditambahkan.
--}}
@props(['rows' => [], 'blank' => [], 'addLabel' => 'Tambah baris'])
<div x-data="{ rows: @js(array_values($rows ?: [$blank])), blank: @js($blank) }" {{ $attributes->class('space-y-3') }}>
    <template x-for="(row, i) in rows" :key="i">
        <div class="flex flex-wrap items-end gap-3 border border-line bg-surface p-3">
            {{ $slot }}
            <button type="button" class="ml-auto px-2 py-2 text-[13px] text-error hover:underline" @click="rows.splice(i, 1)" x-show="rows.length > 1" aria-label="Hapus baris">Hapus</button>
        </div>
    </template>
    <button type="button" class="btn btn-secondary btn-sm" @click="rows.push({ ...blank })">+ {{ $addLabel }}</button>
</div>
