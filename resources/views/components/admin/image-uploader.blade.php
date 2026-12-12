{{--
    Unggah banyak foto dengan pratinjau. Field: {name}[] (file baru), remove_images[] (id foto lama yang dihapus).
    images = koleksi ProductImage yang sudah ada.
--}}
@props(['name' => 'images', 'images' => collect()])
<div x-data="{ previews: [], pick(e) { this.previews = [...e.target.files].map((f) => URL.createObjectURL(f)) } }" {{ $attributes }}>
    @if ($images->isNotEmpty())
        <ul class="mb-4 grid grid-cols-3 gap-3 sm:grid-cols-5">
            @foreach ($images as $img)
                <li>
                    <label class="block cursor-pointer has-[:checked]:opacity-40">
                        <img src="{{ $img->url }}" alt="" class="aspect-[4/5] w-full bg-photo object-cover">
                        <span class="mt-1 flex items-center gap-1 text-[12px]"><input type="checkbox" name="remove_images[]" value="{{ $img->id }}"> Hapus</span>
                    </label>
                </li>
            @endforeach
        </ul>
    @endif
    <input type="file" name="{{ $name }}[]" multiple accept="image/jpeg,image/png,image/webp" @change="pick" class="block w-full text-[14px] file:mr-4 file:border file:border-ink file:bg-surface file:px-4 file:py-2 file:font-mono file:text-[12px] file:uppercase">
    <p class="mt-1 text-[12px] text-ink-2">JPG/PNG/WebP, maks. 5 MB per foto. Foto diperkecil otomatis.</p>
    <ul x-show="previews.length" x-cloak class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-5">
        <template x-for="src in previews" :key="src"><li><img :src="src" alt="" class="aspect-[4/5] w-full bg-photo object-cover"></li></template>
    </ul>
</div>
