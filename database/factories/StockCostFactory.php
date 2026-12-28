<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockCost;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockCost>
 */
class StockCostFactory extends Factory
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
            'dep' => 1,
            'gest' => 1,
            'cantin' => 10,
            'cantout' => 0,
            'cantstoc' => 10,
            'cost' => fake()->randomFloat(4, 1, 100),
            'datacost' => now(),
            'data' => now(),
        ];
    }

    /**
     * Link the layer to a product through the ERP key.
     */
    public function forProduct(Product $product): static
    {
        return $this->state(fn (array $attributes) => $product->only(['clasa', 'grupa', 'art']));
    }
}
