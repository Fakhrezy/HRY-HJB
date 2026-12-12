{{--
    Unggah banyak foto dengan pratinjau. Field: {name}[] (file baru), remove_images[] (id foto lama yang dihapus).
    images = koleksi ProductImage yang sudah ada. colors = daftar warna varian: jika ada, tiap foto bisa dikaitkan
    ke satu warna (image_colors[id], new_images_color) agar foto di halaman produk ikut berganti saat warna dipilih.
--}}
@props(['name' => 'images', 'images' => collect(), 'colors' => []])
<div x-data="{ previews: [], pick(e) { this.previews = [...e.target.files].map((f) => URL.createObjectURL(f)) } }" {{ $attributes }}>
    @if ($images->isNotEmpty())
        <ul class="mb-4 grid grid-cols-3 gap-3 sm:grid-cols-5">
            @foreach ($images as $img)
                <li>
                    <label class="block cursor-pointer has-[:checked]:opacity-40">
                        <img src="{{ $img->url }}" alt="" class="aspect-[4/5] w-full bg-photo object-cover">
                        <span class="mt-1 flex items-center gap-1 text-[12px]"><input type="checkbox" name="remove_images[]" value="{{ $img->id }}"> Hapus</span>
                    </label>
                    @if ($colors)
                        <select name="image_colors[{{ $img->id }}]" class="input mt-1 !h-8 !px-1 text-[12px]" aria-label="Warna foto">
                            <option value="">Semua warna</option>
                            @foreach ($colors as $c)<option value="{{ $c }}" @selected($img->color === $c)>{{ $c }}</option>@endforeach
                        </select>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    <input type="file" name="{{ $name }}[]" multiple accept="image/jpeg,image/png,image/webp" @change="pick" class="block w-full text-[14px] file:mr-4 file:border file:border-ink file:bg-surface file:px-4 file:py-2 file:font-mono file:text-[12px] file:uppercase">
    <p class="mt-1 text-[12px] text-ink-2">JPG/PNG/WebP, maks. 5 MB per foto. Foto diperkecil otomatis.</p>
    @if ($colors)
        <label class="mt-3 block text-[12px]">Warna untuk foto baru
            <select name="new_images_color" class="input !h-10 max-w-xs">
                <option value="">Semua warna</option>
                @foreach ($colors as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
            </select>
        </label>
    @endif
    <ul x-show="previews.length" x-cloak class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-5">
        <template x-for="src in previews" :key="src"><li><img :src="src" alt="" class="aspect-[4/5] w-full bg-photo object-cover"></li></template>
    </ul>
</div>
