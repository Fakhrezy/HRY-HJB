<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'color' => fake()->unique()->safeColorName(),
            'size' => 'All size',
            'sku' => strtoupper(fake()->unique()->bothify('HRY-####-??')),
        ];
    }
}
