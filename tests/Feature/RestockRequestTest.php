<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestockRequestTest extends TestCase
{
    use RefreshDatabase;

    private function soldOut(): ProductVariant
    {
        $p = Product::factory()->create(['slug' => 'gamis-aira']);

        return ProductVariant::factory()->create(['product_id' => $p->id, 'color' => 'Krem', 'size' => 'M']);
    }

    public function test_request_is_stored_once_per_normalized_phone(): void
    {
        $v = $this->soldOut();

        $this->post("/kabari/{$v->id}", ['phone' => '0812-3456-7890'])
            ->assertRedirect('/produk/gamis-aira')
            ->assertSessionHas('restock');
        $this->post("/kabari/{$v->id}", ['phone' => '+6281234567890']);

        $this->assertDatabaseCount('restock_requests', 1);
        $this->assertDatabaseHas('restock_requests', ['product_variant_id' => $v->id, 'phone' => '6281234567890', 'notified_at' => null]);
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $v = $this->soldOut();

        $this->from('/produk/gamis-aira')
            ->post("/kabari/{$v->id}", ['phone' => '12345', 'variant_id' => $v->id])
            ->assertRedirect('/produk/gamis-aira')
            ->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('restock_requests', 0);
    }

    public function test_in_stock_variant_is_not_stored(): void
    {
        $v = $this->soldOut();
        Stock::move($v, 3, 'restock');

        $this->post("/kabari/{$v->id}", ['phone' => '081234567890'])->assertSessionHas('restock');
        $this->assertDatabaseCount('restock_requests', 0);
    }

    public function test_rate_limited_to_five_per_minute(): void
    {
        $v = $this->soldOut();

        foreach (range(1, 5) as $i) {
            $this->post("/kabari/{$v->id}", ['phone' => '08123456789'.$i])->assertRedirect();
        }
        $this->post("/kabari/{$v->id}", ['phone' => '081234567899'])->assertTooManyRequests();
    }
}
