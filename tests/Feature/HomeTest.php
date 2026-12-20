<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_categories_featured_and_bestsellers_from_db(): void
    {
        $this->seed(CatalogSeeder::class);
        Product::where('name', 'Pashmina Voile Aisha')->update(['is_active' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Pashmina', '11 item', 'Bergo', 'Khimar'])
            ->assertSeeInOrder(['Pilihan Minggu Ini', 'Gamis Linen Aira', 'Paling Diminati', 'Bergo Jersey Ayra'])
            ->assertDontSee('Pashmina Voile Aisha')
            ->assertSee('Bergabung sebagai Reseller Hureeya');
    }

    public function test_home_categories_use_icons_matching_slug_with_fallback(): void
    {
        $this->seed(CatalogSeeder::class);
        \App\Models\Category::where('slug', 'khimar')->update(['slug' => 'kategori-baru']);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['data-icon="pashmina"', 'Pashmina', 'data-icon="hijab"', 'Bergo', 'data-icon="tag"', 'Khimar'], false);
    }
}
