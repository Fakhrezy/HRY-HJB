@if ($paginator->hasPages())
    @php($box = 'flex size-11 items-center justify-center border border-line-strong font-mono text-[13px]')
    <nav aria-label="Halaman" class="mt-16 flex flex-wrap items-center justify-center gap-2">
        @if (! $paginator->onFirstPage())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="link-underline mr-4 inline-flex items-center gap-2 text-[14px]"><svg class="size-4 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg> Sebelumnya</a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="flex size-11 items-center justify-center font-mono text-[13px] text-ink-2" aria-hidden="true">…</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="{{ $box }} bg-ink text-canvas" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="{{ $box }} text-ink hover:border-ink" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="link-underline ml-4 inline-flex items-center gap-2 text-[14px]">Berikutnya <svg class="size-4 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></a>
        @endif
    </nav>
@endif
