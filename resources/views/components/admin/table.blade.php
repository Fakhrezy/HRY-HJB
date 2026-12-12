{{-- Tabel admin: slot head = <tr><th>…, isi = baris <tr>. paginator opsional (query filter ikut terbawa). --}}
@props(['paginator' => null, 'empty' => 'Belum ada data.'])
<div class="overflow-x-auto border border-line bg-surface">
    <table {{ $attributes->class('w-full text-left text-[14px] leading-5') }}>
        <thead class="border-b border-line bg-canvas font-mono text-[11px] uppercase tracking-[0.08em] text-ink-2 [&_th]:px-4 [&_th]:py-3 [&_th]:font-medium">{{ $head }}</thead>
        <tbody class="divide-y divide-line [&_td]:px-4 [&_td]:py-3">
            @if (trim($slot) === '')
                <tr><td colspan="99" class="text-center text-ink-2">{{ $empty }}</td></tr>
            @else
                {{ $slot }}
            @endif
        </tbody>
    </table>
</div>
@if ($paginator)
    <div class="mt-6">{{ $paginator->withQueryString()->onEachSide(1)->links('partials.pagination') }}</div>
@endif
