<?php

namespace Database\Factories;

use App\Models\Kid;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kid>
 */
class KidFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->firstName(),
            'color' => fake()->hexColor(),
            'avatar' => fake()->randomElement(['🦖', '🦄', '🚀', '🐙', '🦊']),
            'sort_order' => 0,
            'archived_at' => null,
        ];
    }
}
