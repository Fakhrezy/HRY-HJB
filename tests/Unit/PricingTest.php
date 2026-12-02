<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\User;
use App\Support\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_unit_price_per_role(): void
    {
        $product = Product::factory()->create(['price' => 389000]);

        $this->assertSame(389000, Pricing::unitPrice($product), 'tamu = eceran');
        $this->assertSame(389000, Pricing::unitPrice($product, User::factory()->create()), 'pelanggan = eceran');
        $this->assertSame(389000, Pricing::unitPrice($product, User::factory()->reseller('pending')->create()), 'reseller pending = eceran');
        $this->assertSame(389000, Pricing::unitPrice($product, User::factory()->reseller('rejected')->create()), 'reseller rejected = eceran');
        $this->assertSame(350100, Pricing::unitPrice($product, User::factory()->reseller('approved', 10)->create()), 'approved 10% = 90%');
        $this->assertSame(330650, Pricing::unitPrice($product, User::factory()->reseller('approved', 15)->create()), 'approved 15%');
    }

    public function test_price_component_shows_wholesale_to_approved_reseller(): void
    {
        $product = Product::factory()->create(['price' => 100000, 'is_active' => true]);

        $this->get(route('product.show', $product))->assertSee('Rp 100.000')->assertSee('harga grosir');
        $this->actingAs(User::factory()->reseller('approved', 20)->create())
            ->get(route('product.show', $product))->assertSee('Rp 80.000')->assertDontSee('Rp 100.000');
    }
}
