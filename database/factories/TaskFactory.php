<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\Chore;
use App\Models\Kid;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'chore_id' => Chore::factory(),
            'kid_id' => Kid::factory(),
            'household_date' => '2026-11-30',
            'points' => 1,
            'missed_penalty' => 0,
            'penalty_waived' => false,
            'status' => TaskStatus::Open,
            'due_at' => '2026-12-01 11:00:00',
            'completed_at' => null,
            'missed_at' => null,
        ];
    }
}
