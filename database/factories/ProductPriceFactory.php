<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductPrice>
 */
class ProductPriceFactory extends Factory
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
            'pret' => fake()->randomFloat(2, 1, 500),
            'pretdesc' => '',
            'cf' => true,
            'pretnir' => true,
            'data' => now(),
        ];
    }

    /**
     * Link the price to a product through the ERP key.
     */
    public function forProduct(Product $product): static
    {
        return $this->state(fn (array $attributes) => $product->only(['clasa', 'grupa', 'art']));
    }
}
