<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\Stock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Data dummy dari prototipe. Stok awal hanya lewat Stock::move('restock'). */
class CatalogSeeder extends Seeder
{
    private const COLORS = [
        'Hitam' => '#111111', 'Taupe' => '#8B7B6B', 'Sage' => '#9AA58B', 'Dusty Rose' => '#D9A9A4',
        'Krem' => '#EDE3CF', 'Mocha' => '#8A6A55', 'Navy' => '#1F2A44', 'Camel' => '#C19A6B',
    ];

    private const CATEGORIES = [
        'Hijab' => ['Pashmina', 'Bergo', 'Khimar', 'Instan', 'Segi Empat'],
        'Gamis' => [],
        'Tunik' => ['Tunik', 'Outer', 'Rok'],
        'Aksesoris' => [],
    ];

    // [nama, kategori, bahan, warna utama, harga, berat gram, baru, pilihan, terjual]
    private const PRODUCTS = [
        ['Gamis Linen Aira', 'Gamis', 'Linen premium', 'Krem', 389000, 550, true, true, 64],
        ['Pashmina Silk Voile', 'Pashmina', 'Voile premium', 'Taupe', 129000, 150, true, true, 88],
        ['Khimar Ceruty Layla', 'Khimar', 'Ceruty', 'Hitam', 159000, 250, false, true, 47],
        ['Bergo Instan Nara', 'Instan', 'Jersey', 'Mocha', 99000, 180, false, true, 52],
        ['Tunik Katun Zahra', 'Tunik', 'Katun', 'Sage', 229000, 350, false, true, 31],
        ['Outer Rajut Dania', 'Outer', 'Rajut', 'Camel', 275000, 450, false, true, 22],
        ['Pashmina Plisket Salma', 'Pashmina', 'Plisket', 'Krem', 119000, 160, false, false, 212],
        ['Gamis Satin Kirana', 'Gamis', 'Satin', 'Dusty Rose', 459000, 600, false, false, 187],
        ['Pashmina Voile Aisha', 'Pashmina', 'Voile', 'Krem', 109000, 150, false, false, 164],
        ['Bergo Jersey Ayra', 'Bergo', 'Jersey', 'Mocha', 89000, 170, false, false, 151],
        ['Gamis Katun Naila', 'Gamis', 'Katun', 'Sage', 329000, 550, true, false, 18],
        ['Outer Blazer Maira', 'Outer', 'Crepe', 'Camel', 349000, 500, true, false, 12],
        ['Pashmina Katun Dewi', 'Pashmina', 'Katun', 'Mocha', 89000, 160, true, false, 9],
        ['Khimar Syari Zulfa', 'Khimar', 'Ceruty', 'Hitam', 175000, 280, false, false, 40],
        ['Pashmina Ceruty Alma', 'Pashmina', 'Ceruty', 'Sage', 135000, 150, false, false, 36],
        ['Pashmina Chiffon Nisa', 'Pashmina', 'Chiffon', 'Hitam', 125000, 140, false, false, 58],
        ['Pashmina Linen Sari', 'Pashmina', 'Linen', 'Taupe', 139000, 170, false, false, 27],
        ['Pashmina Motif Laila', 'Pashmina', 'Katun', 'Sage', 95000, 160, false, false, 44],
        ['Pashmina Oval Zahira', 'Pashmina', 'Voile', 'Navy', 115000, 150, false, false, 33],
        ['Pashmina Rajut Kayla', 'Pashmina', 'Rajut', 'Camel', 149000, 220, false, false, 15],
        ['Pashmina Satin Rania', 'Pashmina', 'Satin', 'Dusty Rose', 99000, 150, false, false, 71],
        ['Pashmina Shawl Amira', 'Pashmina', 'Wol peach', 'Krem', 169000, 200, false, false, 24],
        ['Rok Plisket Elara', 'Rok', 'Plisket', 'Krem', 199000, 300, false, false, 29],
        ['Tunik Linen Hana', 'Tunik', 'Linen', 'Taupe', 249000, 350, false, false, 20],
    ];

    private const APPAREL = ['Gamis', 'Tunik', 'Outer', 'Rok'];

    public function run(): void
    {
        mt_srand(42); // stok dummy sama di setiap seed

        $brands = collect(['Kazami', 'Coverme', 'Maleeka', 'LS Hijab', 'TIWS'])
            ->map(fn ($name, $i) => Brand::create(['name' => $name, 'slug' => Str::slug($name), 'sort' => $i]));

        $cats = [];
        $sort = 0;
        foreach (self::CATEGORIES as $parent => $children) {
            $cats[$parent] = $p = Category::create(['name' => $parent, 'slug' => Str::slug($parent), 'sort' => $sort++]);
            foreach ($children as $i => $child) {
                // sub "Tunik" di bawah induk "Tunik" menimpa kunci induk: produk masuk ke sub-kategori
                $slug = Str::slug($child === $parent ? "$child harian" : $child);
                $cats[$child] = Category::create(['parent_id' => $p->id, 'name' => $child, 'slug' => $slug, 'sort' => $i]);
            }
        }

        foreach (self::PRODUCTS as $i => [$name, $cat, $material, $color, $price, $weight, $new, $featured, $sold]) {
            $apparel = in_array($cat, self::APPAREL, true);
            $product = Product::create([
                'brand_id' => $brands[$i % $brands->count()]->id,
                'category_id' => $cats[$cat]->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'material' => $material,
                'short_desc' => "{$material} lembut yang nyaman dipakai seharian.",
                'description' => "{$name} dari bahan {$material} yang jatuh dan ringan. Potongan sederhana yang mudah dipadukan untuk kegiatan sehari-hari maupun acara.",
                'details' => [$material, $apparel ? 'Busui friendly' : 'Tidak menerawang', $apparel ? 'Ukuran S sampai XL' : 'Ukuran 75 × 180 cm'],
                'care' => 'Cuci tangan dengan air dingin, jangan diperas, setrika suhu rendah.',
                'price' => $price,
                'weight_grams' => $weight,
                'is_new' => $new,
                'is_featured' => $featured,
                'sold_count' => $sold,
            ]);

            $colors = collect(array_keys(self::COLORS))->reject(fn ($c) => $c === $color)->shuffle()->take(2)->prepend($color);
            $sizes = $apparel ? ['S', 'M', 'L', 'XL'] : ['All size'];

            foreach ($colors as $c => $colorName) {
                $product->images()->create(['color' => $colorName, 'path' => 'img/placeholder-product.svg', 'sort' => $c]);
                foreach ($sizes as $size) {
                    $variant = $product->variants()->create([
                        'color' => $colorName,
                        'color_hex' => self::COLORS[$colorName],
                        'size' => $size,
                        'sku' => strtoupper(sprintf('HRY-%02d-%s-%s', $i + 1, Str::substr(Str::slug($colorName, ''), 0, 3), Str::slug($size, ''))),
                    ]);
                    $qty = mt_rand(0, 4) === 0 ? 0 : mt_rand(3, 25); // ±20% varian habis, untuk uji "Kabari saya"
                    if ($qty > 0) {
                        Stock::move($variant, $qty, 'restock', note: 'Stok awal (seeder)');
                    }
                }
            }
        }
    }
}
