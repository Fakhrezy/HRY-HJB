{{-- :items="['Beranda' => url('/'), 'Gamis' => url('/katalog/gamis'), 'Gamis Linen Aira' => null]" — item terakhir = halaman ini --}}
@props(['items'])
<nav aria-label="Breadcrumb" {{ $attributes }}>
    <ol class="flex flex-wrap items-center gap-2 text-[12px] leading-4 text-ink-2">
        @foreach ($items as $label => $href)
            @if ($loop->last)
                <li class="text-ink" aria-current="page">{{ $label }}</li>
            @else
                <li><a href="{{ $href }}" class="link-underline">{{ $label }}</a></li>
                <li aria-hidden="true">/</li>
            @endif
        @endforeach
    </ol>
</nav>
