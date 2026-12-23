<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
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
            'art' => fake()->unique()->lexify('????????????'),
            'desc1' => fake()->lexify('????????????'),
            'um' => 'BUC',
            'tax1' => 0,
            'tax2' => 0.11,
            'valuta' => 'RON',
            'tip' => 'Produs Finit',
            'activ' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'activ' => false,
        ]);
    }
}
