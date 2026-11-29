<?php

use Illuminate\Support\Facades\Blade;

it('renders its filters, chips, search and end, sending search: attributes to the search box', function () {
    $this->withViewErrors([]);

    $html = Blade::render(<<<'BLADE'
        <x-toolbar search="Search a chore" search:wire:model.live.debounce="search" data-test="the-toolbar">
            <x-slot:filters><span data-test="the-filters"></span></x-slot:filters>
            <x-slot:chips><span data-test="the-chips"></span></x-slot:chips>
            <x-slot:end><span data-test="the-end"></span></x-slot:end>
        </x-toolbar>
    BLADE);

    expect($html)
        ->toContain('data-test="the-toolbar"')
        ->toContain('data-test="toolbar-filter"')
        ->toContain('data-test="the-filters"')
        ->toContain('data-test="the-chips"')
        ->toContain('data-test="the-end"')
        ->toMatch('/<input[^>]*placeholder="Search a chore"[^>]*wire:model\.live\.debounce="search"/')
        ->not->toMatch('/<div[^>]*wire:model\.live\.debounce/');
});

it('shows how many filters are applied', function () {
    expect(Blade::render('<x-toolbar.filter :applied="2" />'))
        ->toMatch('/data-test="toolbar-applied"[^>]*>.*?\b2\b/s');
});

it('keeps the filter menu open while you pick', function () {
    expect(Blade::render('<x-toolbar.filter><span data-test="a-filter"></span></x-toolbar.filter>'))
        ->toMatch('/<ui-menu[^>]*keep-open/')
        ->toContain('data-test="a-filter"');
});

it('clears an applied filter from its chip’s ✕, named for the filter', function () {
    $label = e(__('Clear the :label filter', ['label' => 'Missed']));

    expect(Blade::render('<x-toolbar.chip wire:click="clear(\'missed\')">Missed</x-toolbar.chip>'))
        ->toMatch('/<button[^>]*aria-label="'.preg_quote($label, '/').'"[^>]*wire:click="clear\(\'missed\'\)"/');
});
