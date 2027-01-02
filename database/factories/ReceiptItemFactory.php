<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ReceiptItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReceiptItem>
 */
class ReceiptItemFactory extends Factory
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
            'nrbonf' => fake()->numberBetween(1, 100000),
            'casa' => 1,
            'art' => fake()->lexify('????????????'),
            'cant' => fake()->randomFloat(3, 1, 10),
            'data' => now(),
            'inchidzi' => false,
        ];
    }

    /**
     * Link the line to a product through the ERP key.
     */
    public function forProduct(Product $product): static
    {
        return $this->state(fn (array $attributes) => $product->only(['art']));
    }

    /**
     * A line already taken out of the stock by the ERP.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes) => ['inchidzi' => true]);
    }
}
