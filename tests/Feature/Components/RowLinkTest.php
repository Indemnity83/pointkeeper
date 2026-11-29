<?php

use Illuminate\Support\Facades\Blade;

it('links to a page given an href', function () {
    expect(Blade::render('<x-row-link href="/kids/7" data-test="the-link">Ben</x-row-link>'))
        ->toMatch('/<a[^>]*href="\/kids\/7"[^>]*data-row-link/')
        ->toContain('data-test="the-link"')
        ->toContain('Ben');
});

it('opens a drawer given a modal, as a button', function () {
    expect(Blade::render('<x-row-link modal="day-off" wire:click="openDayOff(3)">Spring Break</x-row-link>'))
        ->toMatch('/<button[^>]*type="button"/')
        ->toContain('x-on:click="$flux.modal(&#039;day-off&#039;).show()"')
        ->toContain('wire:click="openDayOff(3)"')
        ->toContain('data-row-link');
});

it('renders a row link with neither href nor modal as a plain title', function () {
    expect(Blade::render('<x-row-link>Feed the dogs</x-row-link>'))
        ->toContain('Feed the dogs')
        ->not->toContain('href=')
        ->not->toContain('<button')
        ->not->toContain('data-row-link');
});
