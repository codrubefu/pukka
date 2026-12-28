<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state: a person.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idfirma' => 1,
            'activ' => true,
            'pj' => false,
            'cnpcui' => '0000000000000',
            'den' => fake()->lastName(),
            'prenume' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'soldcurent' => 0,
        ];
    }

    public function company(): static
    {
        return $this->state(fn (array $attributes) => [
            'pj' => true,
            'cnpcui' => fake()->unique()->numerify('RO########'),
            'prenume' => '',
        ]);
    }
}
