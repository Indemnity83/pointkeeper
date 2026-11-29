<?php

use Illuminate\Support\Facades\Blade;

it('renders its heading, text and add, with its attributes', function () {
    $html = Blade::render(<<<'BLADE'
        <x-empty-state heading="No chores yet" text="Each chore you set up is listed here." data-test="no-chores">
            <button wire:click="openAdd" data-test="add-chore">Add a chore</button>
        </x-empty-state>
    BLADE);

    expect($html)
        ->toContain('data-test="no-chores"')
        ->toContain('No chores yet')
        ->toContain('Each chore you set up is listed here.')
        ->toContain('<button wire:click="openAdd" data-test="add-chore">Add a chore</button>');
});

it('renders with only its heading', function () {
    expect(Blade::render('<x-empty-state heading="Nothing matches" data-test="no-match" />'))
        ->toContain('data-test="no-match"')
        ->toContain('Nothing matches');
});
