<?php

namespace Database\Seeders;

use App\Models\Chore;
use App\Models\Kid;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'parent@example.com'], ['name' => 'Parent', 'password' => bcrypt('password')]);

        $ava = Kid::firstOrCreate(['slug' => 'ava'], ['name' => 'Ava']);
        $ben = Kid::firstOrCreate(['slug' => 'ben'], ['name' => 'Ben']);
        $both = [$ava->id, $ben->id];
        $common = ['starts_on' => '2026-11-01', 'due_window' => 'same_day', 'kid_ids' => $both];

        foreach ([
            ['name' => 'Make bed', 'points' => 2, 'rrule' => 'FREQ=DAILY', 'assignment_mode' => 'each'],
            ['name' => 'Hang up backpack', 'points' => 1, 'rrule' => 'FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR', 'assignment_mode' => 'each'],
            ['name' => 'Feed the dogs', 'points' => 5, 'missed_penalty' => 2, 'rrule' => 'FREQ=DAILY',
                'assignment_mode' => 'rotation', 'rotation_period' => 'per_week', 'rotation_anchor' => '2026-11-01'],
            ['name' => 'Take out trash', 'points' => 3, 'rrule' => 'FREQ=WEEKLY;BYDAY=TU', 'due_window' => 'until_next',
                'assignment_mode' => 'rotation', 'rotation_period' => 'per_occurrence', 'rotation_anchor' => '2026-11-03'],
        ] as $chore) {
            Chore::firstOrCreate(['name' => $chore['name']], $chore + $common);
        }
    }
}
