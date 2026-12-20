<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->sentence(3),
            'author' => fake()->name(),
            'available_quantity' => fake()->numberBetween(1, 10),
            'price' => fake()->randomFloat(2, 1000, 20000),
            'description' => fake()->paragraph(),
        ];
    }

    /** A book with no copies left. */
    public function unavailable(): static
    {
        return $this->state(['available_quantity' => 0]);
    }
}
