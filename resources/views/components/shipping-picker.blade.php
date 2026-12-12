{{--
    Tujuan + layanan kurir. Field yang dikirim: destination_id, destination_label, shipping ("kurir|layanan").
    weight = total berat (gram) dari server. Nilai lama (old()/profil) diisi lewat destination-id/-label/selected.
--}}
@props(['weight', 'destinationId' => null, 'destinationLabel' => null, 'selected' => null])
<div x-data="shippingPicker(@js([
        'weight' => (int) $weight,
        'id' => old('destination_id', $destinationId),
        'label' => old('destination_label', $destinationLabel),
        'selected' => old('shipping', $selected),
        'error' => $errors->first('shipping'),
        'urls' => ['destinations' => route('shipping.destinations'), 'rates' => route('shipping.rates')],
    ]))" @weight-changed.window.debounce.500ms="setWeight($event.detail.weight)" {{ $attributes->class('space-y-5') }}>
    <input type="hidden" name="destination_id" :value="destId">
    <input type="hidden" name="destination_label" :value="destLabel">

    <div class="relative">
        <label class="label-mono mb-2 block" for="destination-search">Kecamatan / kota tujuan</label>
        <input id="destination-search" class="input" type="text" autocomplete="off" placeholder="Ketik minimal 3 huruf, mis. Rajeg"
               role="combobox" aria-autocomplete="list" aria-controls="destination-list" :aria-expanded="open.toString()"
               x-model="q" @input.debounce.400ms="search()" @keydown.escape="open = false" @click.outside="open = false"
               @error('destination_id') aria-invalid="true" @enderror>
        <ul id="destination-list" role="listbox" x-show="open && results.length" x-cloak
            class="absolute z-20 mt-1 max-h-72 w-full overflow-auto border border-line-strong bg-surface shadow-sm">
            <template x-for="d in results" :key="d.id">
                <li role="option">
                    <button type="button" class="block w-full px-4 py-3 text-left text-[14px] leading-5 hover:bg-warm" @click="pick(d)" x-text="d.label"></button>
                </li>
            </template>
        </ul>
        <p x-show="open && q.trim().length >= 3 && !results.length" x-cloak class="mt-2 text-[14px] leading-5 text-ink-2">Tujuan tidak ditemukan. Coba nama kecamatan.</p>
        <p class="field-error" role="alert">{{ $errors->first('destination_id') }}</p>
    </div>

    <fieldset>
        <legend class="label-mono mb-2">Layanan kurir</legend>
        <p x-show="!destId" class="text-[14px] leading-5 text-ink-2">Pilih tujuan untuk melihat ongkir.</p>
        <p x-show="destId && weight < 1" x-cloak class="text-[14px] leading-5 text-ink-2">Isi jumlah pesanan untuk melihat ongkir.</p>
        <p x-show="loading" x-cloak class="text-[14px] leading-5 text-ink-2" aria-live="polite">Menghitung ongkir…</p>
        <div class="space-y-3">
            <template x-for="r in rates" :key="key(r)">
                <label class="flex cursor-pointer items-center gap-4 border border-line bg-surface px-4 py-4 has-[:checked]:border-ink">
                    <input type="radio" name="shipping" class="sr-only" :value="key(r)" x-model="selected">
                    <span class="radio-dot"></span>
                    <span class="flex-1 text-[16px] leading-6">
                        <span x-text="r.name + ' ' + r.service"></span>
                        <span class="block text-[12px] leading-4 text-ink-2" x-show="r.etd" x-text="'Estimasi ' + r.etd"></span>
                    </span>
                    <span class="price !text-[14px]" x-text="'Rp ' + r.cost.toLocaleString('id-ID')"></span>
                </label>
            </template>
        </div>
        <p class="field-error" role="alert" x-text="error"></p>
    </fieldset>
</div>
