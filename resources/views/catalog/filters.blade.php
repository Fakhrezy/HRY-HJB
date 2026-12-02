@use('App\Http\Controllers\CatalogController', 'C')
@php
    $checked = fn (string $key, string $value) => in_array($value, $filters[$key] ?? [], true);
    $h3 = 'mb-3 font-serif text-[16px] font-bold leading-6';
@endphp
<aside aria-label="Filter produk" x-data="{ open: false }">
    <div class="flex items-center justify-between">
        <h2 class="label-mono">
            <button type="button" class="lg:pointer-events-none" @click="open = ! open" :aria-expanded="open" aria-controls="filter-form">Filter <span class="lg:hidden" x-text="open ? '−' : '+'">+</span></button>
        </h2>
        <a href="{{ url()->current() }}" class="text-[12px] leading-4 text-ink-2 link-underline">Hapus semua</a>
    </div>

    <form id="filter-form" method="GET" action="{{ url()->current() }}" data-filter-form
          class="mt-5 border-t border-line pt-6 lg:block" :class="open ? 'block' : 'hidden'">
        @if (filled($filters['q'] ?? null))
            <input type="hidden" name="q" value="{{ $filters['q'] }}">
        @endif

        @foreach ([['kategori', 'Kategori', $facets['categories']], ['brand', 'Brand', $facets['brands']]] as [$key, $label, $options])
            @if ($options->count() > 1)
                <fieldset class="mb-6 border-b border-line pb-6">
                    <legend class="{{ $h3 }}">{{ $label }}</legend>
                    @foreach ($options as $o)
                        <label class="flex cursor-pointer items-center gap-3 py-2 text-[14px] leading-5">
                            <input type="checkbox" name="{{ $key }}[]" value="{{ $o['value'] }}" class="checkbox" @checked($checked($key, $o['value']))>
                            <span class="flex-1">{{ $o['label'] }}</span>
                            <span class="font-mono text-[12px] tabular-nums text-ink-2">{{ $o['count'] }}</span>
                        </label>
                    @endforeach
                </fieldset>
            @endif
        @endforeach

        @if ($facets['sizes']->count() > 1)
            <fieldset class="mb-6 border-b border-line pb-6">
                <legend class="{{ $h3 }}">Ukuran</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($facets['sizes'] as $size)
                        <label>
                            <input type="radio" name="ukuran" value="{{ $size }}" class="peer sr-only" @checked(($filters['ukuran'] ?? null) === $size)>
                            <span class="chip">{{ $size }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endif

        <fieldset class="mb-6 border-b border-line pb-6">
            <legend class="{{ $h3 }}">Harga</legend>
            <div class="relative h-6" data-price-range>
                <div class="absolute left-0 right-0 top-1/2 h-px -translate-y-1/2 bg-line-strong/50"></div>
                <div data-fill class="absolute top-1/2 h-0.5 -translate-y-1/2 bg-accent-strong"></div>
                <input name="min" class="range" type="range" min="{{ C::PRICE_MIN }}" max="{{ C::PRICE_MAX }}" step="5000" value="{{ $filters['min'] ?? C::PRICE_MIN }}" aria-label="Harga minimum">
                <input name="max" class="range" type="range" min="{{ C::PRICE_MIN }}" max="{{ C::PRICE_MAX }}" step="5000" value="{{ $filters['max'] ?? C::PRICE_MAX }}" aria-label="Harga maksimum">
            </div>
            <div class="mt-2 flex justify-between font-mono text-[12px] tabular-nums text-ink-2">
                <span data-min-label>{{ rupiah($filters['min'] ?? C::PRICE_MIN) }}</span><span data-max-label>{{ rupiah($filters['max'] ?? C::PRICE_MAX) }}</span>
            </div>
        </fieldset>

        @if ($facets['colors']->count() > 1)
            <fieldset class="mb-6 border-b border-line pb-6">
                <legend class="{{ $h3 }}">Warna</legend>
                <div class="flex flex-wrap gap-3">
                    @foreach ($facets['colors'] as $c)
                        <label title="{{ $c->color }}">
                            <input type="checkbox" name="warna[]" value="{{ $c->color }}" class="peer sr-only" @checked($checked('warna', $c->color))>
                            <span class="swatch block" style="background: {{ $c->color_hex ?? '#e2dacb' }}"></span>
                            <span class="sr-only">{{ $c->color }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endif

        @if ($facets['materials']->count() > 1)
            <fieldset class="mb-6 border-b border-line pb-6">
                <legend class="{{ $h3 }}">Bahan</legend>
                @foreach ($facets['materials'] as $o)
                    <label class="flex cursor-pointer items-center gap-3 py-2 text-[14px] leading-5">
                        <input type="checkbox" name="bahan[]" value="{{ $o['value'] }}" class="checkbox" @checked($checked('bahan', $o['value']))>
                        <span class="flex-1">{{ $o['label'] }}</span>
                        <span class="font-mono text-[12px] tabular-nums text-ink-2">{{ $o['count'] }}</span>
                    </label>
                @endforeach
            </fieldset>
        @endif

        {{-- Tanpa JS: tombol terapkan. Dengan JS: form terkirim otomatis saat berubah. --}}
        <button type="submit" class="btn btn-primary btn-sm w-full" data-filter-submit>Terapkan</button>
    </form>
</aside>
