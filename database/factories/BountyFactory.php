<?php

namespace Database\Factories;

use App\Enums\BountyStatus;
use App\Models\Bounty;
use App\Models\HouseholdParent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bounty>
 */
class BountyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'points' => 10,
            'expires_on' => null,
            'status' => BountyStatus::Open,
            'taken_by' => null,
            'taken_at' => null,
            'created_by' => HouseholdParent::factory(),
        ];
    }
}
