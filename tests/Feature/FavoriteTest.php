<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login(): void
    {
        $product = Product::factory()->create();

        $this->get('/favorit')->assertRedirect('/masuk');
        $this->post("/favorit/{$product->slug}")->assertRedirect('/masuk');
        $this->get("/produk/{$product->slug}")->assertSee('Masuk untuk menyimpan ke favorit');
    }

    public function test_save_list_and_remove_favorite(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Pashmina Silk']);
        $hidden = Product::factory()->create(['name' => 'Produk Nonaktif']);

        $this->actingAs($user)->post("/favorit/{$product->slug}")->assertRedirect();
        $this->post("/favorit/{$product->slug}"); // dua kali tetap satu
        $this->assertSame(1, $user->favorites()->count());
        $this->get("/produk/{$product->slug}")->assertSee('Tersimpan di favorit');

        $user->favorites()->attach($hidden);
        $hidden->update(['is_active' => false]);
        $this->get('/favorit')->assertOk()->assertSee('Pashmina Silk')->assertDontSee('Produk Nonaktif');
        $this->post("/favorit/{$hidden->slug}")->assertNotFound();

        $this->delete("/favorit/{$product->slug}")->assertRedirect();
        $this->assertFalse($user->favorites()->whereKey($product->id)->exists());
        $this->get('/favorit')->assertSee('Belum ada produk favorit');
    }
}
