<?php

use App\Enums\TaskStatus;
use Illuminate\Support\Facades\Blade;

it('shows a state’s word with the badge’s color', function () {
    expect(Blade::render('<x-status-dot :for="$for" data-test="the-dot" />', ['for' => TaskStatus::Missed]))
        ->toContain('data-test="the-dot"')
        ->toContain('data-status-color="red"')
        ->toContain(TaskStatus::Missed->label());
});

it('says more than the state’s own label through its slot', function () {
    expect(Blade::render('<x-status-dot :for="$for">Missed on Friday</x-status-dot>', ['for' => TaskStatus::Missed]))
        ->toContain('Missed on Friday');
});

it('is slate with nothing for it', function () {
    expect(Blade::render('<x-status-dot :for="null">Nothing</x-status-dot>'))
        ->toContain('data-status-color="zinc"');
});
