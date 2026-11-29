<?php

namespace Database\Factories;

use App\Models\HouseholdParent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HouseholdParent>
 */
class HouseholdParentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
        ];
    }
}
