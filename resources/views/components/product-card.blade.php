{{-- Butuh relasi images ter-eager-load. ratio: kelas aspek foto; "fill" = isi tinggi induk (kartu besar beranda). --}}
@props(['product', 'ratio' => 'aspect-[4/5]'])
@php
    $image = $product->images->first();
    $fill = $ratio === 'fill';
    $url = url('/produk/'.$product->slug);
@endphp
<article {{ $attributes->class(['group', 'flex h-full flex-col' => $fill]) }}>
    <a href="{{ $url }}" @class(['relative block overflow-hidden bg-photo', 'min-h-0 flex-1' => $fill]) tabindex="-1" aria-hidden="true">
        <img src="{{ $image?->url ?? asset('img/placeholder-product.svg') }}" alt="" loading="lazy"
             @class(['w-full object-cover transition-transform duration-200 ease-out group-hover:scale-[1.02]', 'absolute inset-0 h-full' => $fill, $ratio => ! $fill])>
        @if ($product->is_new)
            <span class="absolute left-3 top-3 bg-ink px-2 py-0.5 font-mono text-[10px] font-medium uppercase tracking-[0.08em] text-canvas">New</span>
        @endif
    </a>
    <div class="flex items-start justify-between gap-3 bg-surface px-3 py-3">
        <div class="min-w-0">
            <h3 class="font-serif text-[14px] font-bold leading-5"><a href="{{ $url }}" class="hover:text-accent">{{ $product->name }}</a></h3>
            <p class="text-[12px] leading-4 text-ink-2">{{ collect([$product->material, $image?->color])->filter()->join(' · ') }}</p>
        </div>
        <x-price :product="$product" class="shrink-0 leading-5" />
    </div>
</article>
