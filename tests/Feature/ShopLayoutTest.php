<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ShopLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function render(): string
    {
        return Blade::render("@extends('layouts.shop') @section('content') isi @endsection");
    }

    public function test_navbar_and_footer_come_from_active_parent_categories(): void
    {
        $hijab = Category::factory()->create(['name' => 'Hijab', 'slug' => 'hijab']);
        Category::factory()->create(['name' => 'Pashmina', 'slug' => 'pashmina', 'parent_id' => $hijab->id]);
        Category::factory()->create(['name' => 'Arsip', 'slug' => 'arsip', 'is_active' => false]);

        $html = $this->render();

        $this->assertSame(3, substr_count($html, '>Hijab</a>')); // navbar desktop, mobile, footer
        $this->assertStringNotContainsString('Pashmina', $html);
        $this->assertStringNotContainsString('Arsip', $html);
    }

    public function test_nav_cache_is_cleared_when_category_or_product_saved(): void
    {
        $hijab = Category::factory()->create(['name' => 'Hijab']);
        $this->assertSame(0, Category::nav()->first()->products_total);

        $sub = Category::factory()->create(['parent_id' => $hijab->id]);
        Product::factory()->create(['category_id' => $sub->id]);
        $this->assertSame(1, Category::nav()->first()->products_total);

        Category::factory()->create(['name' => 'Gamis']);
        $this->assertSame(['Hijab', 'Gamis'], Category::nav()->pluck('name')->all());

        // isi cache harus array biasa (store database menolak objek)
        $this->assertIsArray(\Illuminate\Support\Facades\Cache::get('nav'));
        $this->assertStringNotContainsString('O:', serialize(\Illuminate\Support\Facades\Cache::get('nav')));
    }
}
