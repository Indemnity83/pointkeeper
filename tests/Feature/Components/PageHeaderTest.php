<?php

use Illuminate\Support\Facades\Blade;

it('renders the title as the page’s h1, with its meta and attributes', function () {
    expect(Blade::render('<x-page-header title="Unload the dishwasher" meta="Daily · 10 pts" data-test="the-header" />'))
        ->toContain('data-test="the-header"')
        ->toMatch('/<h1[^>]*>\s*Unload the dishwasher\s*<\/h1>/')
        ->toContain('Daily · 10 pts');
});

it('renders its badge and action', function () {
    $html = Blade::render(<<<'BLADE'
        <x-page-header title="Chores">
            <x-slot:badge><span data-test="the-badge"></span></x-slot:badge>
            <x-slot:action><button wire:click="openAdd" data-test="add-chore">Add a chore</button></x-slot:action>
        </x-page-header>
    BLADE);

    expect($html)
        ->toContain('data-test="the-badge"')
        ->toContain('<button wire:click="openAdd" data-test="add-chore">Add a chore</button>');
});
