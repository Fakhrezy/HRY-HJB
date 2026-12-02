<div class="flex items-end justify-between">
    <div>
        <p class="eyebrow">{{ $eyebrow }}</p>
        <h2 class="mt-2 font-serif text-[32px] font-medium leading-10">{{ $title }}</h2>
    </div>
    <a href="{{ $href ?? url('/katalog') }}" class="link-underline inline-flex items-center gap-2 text-[14px] leading-5 text-ink">Lihat semua <svg class="size-4 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></a>
</div>
