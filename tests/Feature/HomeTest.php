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
}
