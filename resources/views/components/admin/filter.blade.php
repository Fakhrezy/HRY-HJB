{{-- Filter daftar admin: form GET, langsung dikirim saat pilihan berubah (URL bisa dibagikan). --}}
<form method="GET" x-data @change="$el.requestSubmit()" {{ $attributes->class('mb-4 flex flex-wrap items-end gap-3') }}>
    {{ $slot }}
    <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
    @if (request()->query())
        <a href="{{ url()->current() }}" class="py-2 text-[14px] text-ink-2 underline underline-offset-4">Reset</a>
    @endif
</form>
