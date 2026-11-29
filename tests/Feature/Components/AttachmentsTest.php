<?php

use Illuminate\Support\Facades\Blade;

it('renders a bordered list of rows with its attributes', function () {
    $html = Blade::render(<<<'BLADE'
        <x-attachments wire:sort="drop" data-test="the-list">
            <x-attachments.item data-test="a-row">Ben</x-attachments.item>
        </x-attachments>
    BLADE);

    expect($html)
        ->toContain('role="list"')
        ->toContain('wire:sort="drop"')
        ->toContain('data-test="the-list"')
        ->toContain('data-test="a-row"')
        ->toContain('Ben');
});

it('renders the band’s heading and buttons, keeping its row out of a sortable list’s drag', function () {
    $html = Blade::render(<<<'BLADE'
        <x-attachments.band heading="Rotation" wire:sort:ignore data-test="the-band">
            <button wire:click="add" data-test="add-kid">Kid</button>
        </x-attachments.band>
    BLADE);

    expect($html)
        ->toMatch('/<li[^>]*wire:sort:ignore/')
        ->toContain('data-test="the-band"')
        ->toContain('Rotation')
        ->toContain('<button wire:click="add" data-test="add-kid">Kid</button>');
});

it('renders an item’s leading, title, note, meta and action, with its attributes', function () {
    $html = Blade::render(<<<'BLADE'
        <x-attachments.item wire:key="kid-7" wire:sort:item="7" data-test="a-kid">
            <x-slot:leading><span data-test="the-leading"></span></x-slot:leading>
            Ben
            <x-slot:note><span data-test="the-note"></span></x-slot:note>
            <x-slot:meta><span data-test="the-meta"></span></x-slot:meta>
            <x-slot:action><button wire:click="remove(7)">Remove</button></x-slot:action>
        </x-attachments.item>
    BLADE);

    expect($html)
        ->toContain('wire:sort:item="7"')
        ->toContain('data-test="a-kid"')
        ->toContain('data-test="the-leading"')
        ->toContain('Ben')
        ->toContain('data-test="the-note"')
        ->toContain('data-test="the-meta"')
        ->toContain('wire:click="remove(7)"')
        ->not->toContain('data-row-link');
});

it('opens a page or a drawer from across an item given an href or a modal', function () {
    expect(Blade::render('<x-attachments.item href="/kids/7">Ben</x-attachments.item>'))
        ->toMatch('/<a[^>]*href="\/kids\/7"[^>]*data-row-link/');

    expect(Blade::render('<x-attachments.item modal="day-off" wire:click="openDayOff(3)">Spring Break</x-attachments.item>'))
        ->toContain('x-on:click="$flux.modal(&#039;day-off&#039;).show()"')
        ->toContain('wire:click="openDayOff(3)"')
        ->toContain('data-row-link');
});
