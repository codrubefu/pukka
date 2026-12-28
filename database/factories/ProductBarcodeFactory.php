<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductBarcode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductBarcode>
 */
class ProductBarcodeFactory extends Factory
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
            'upc' => fake()->ean13(),
            'upcdesc' => '',
            'data' => now(),
            'codint' => false,
        ];
    }

    /**
     * Link the code to a product through the ERP key.
     */
    public function forProduct(Product $product): static
    {
        return $this->state(fn (array $attributes) => $product->only(['clasa', 'grupa', 'art']));
    }

    /**
     * Mark the code as internal to the shop.
     */
    public function internal(): static
    {
        return $this->state(fn (array $attributes) => ['codint' => true]);
    }
}
