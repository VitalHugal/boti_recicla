<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => mb_strtoupper(fake()->words(2, true)),
            'credit' => fake()->numberBetween(100, 1000),
            'qtd' => fake()->numberBetween(1, 50),
        ];
    }
}
