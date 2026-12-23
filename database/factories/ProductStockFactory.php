<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductStock>
 */
class ProductStockFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idfirma' => 1,
            'clasa' => fake()->lexify('??????????'),
            'grupa' => fake()->lexify('??????????'),
            'art' => fake()->lexify('????????????'),
            'gest' => 1,
            'dep' => 1,
            'stoc' => fake()->randomFloat(3, 1, 500),
            'rezervat' => 0,
        ];
    }

    /**
     * Link the stock to a product through the ERP key.
     */
    public function forProduct(Product $product): static
    {
        return $this->state(fn (array $attributes) => $product->only(['clasa', 'grupa', 'art']));
    }
}
