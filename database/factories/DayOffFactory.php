<?php

namespace Database\Factories;

use App\Models\DayOff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A household Day Off unless given a Kid (`->for($kid)`).
 *
 * @extends Factory<DayOff>
 */
class DayOffFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kid_id' => null,
            'starts_on' => '2026-11-30',
            'ends_on' => '2026-11-30',
            'note' => null,
            'parent_id' => null,
        ];
    }
}
