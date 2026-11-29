<?php

namespace Database\Factories;

use App\Enums\AssignmentMode;
use App\Enums\DueWindow;
use App\Enums\RotationPeriod;
use App\Models\Chore;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Chore>
 */
class ChoreFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Feed the dogs', 'Backpack', 'Dishes', 'Make bed']),
            'points' => 1,
            'missed_penalty' => 0,
            'rrule' => 'FREQ=DAILY',
            'starts_on' => '2026-01-01',
            'due_window' => DueWindow::SameDay,
            'assignment_mode' => AssignmentMode::Each,
            'rotation_period' => null,
            'rotation_anchor' => null,
            'archived_at' => null,
        ];
    }

    public function rotation(RotationPeriod $period, string $anchor): static
    {
        return $this->state([
            'assignment_mode' => AssignmentMode::Rotation,
            'rotation_period' => $period,
            'rotation_anchor' => $anchor,
        ]);
    }
}
