<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MediaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title'       => fake()->unique()->words(3, true),
            'type'        => fake()->randomElement(['film', 'series', 'anime']),
            'genre'       => fake()->randomElement(['action', 'drama', 'comedy', 'horror', 'sci-fi']),
            'description' => fake()->sentence(),
        ];
    }
}
