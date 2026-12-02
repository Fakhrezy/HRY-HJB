<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_catalog_with_stock_from_movements(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertSame(24, Product::count());
        $this->assertSame(5, Brand::count());

        $variants = ProductVariant::withSum('movements', 'qty')->get();
        $this->assertTrue($variants->contains(fn ($v) => $v->stock === 0), 'perlu varian habis');
        $variants->each(fn ($v) => $this->assertSame($v->stock, (int) $v->movements_sum_qty));
    }
}
