<?php

use Illuminate\Support\Facades\Blade;

it('renders a list of rows with its attributes', function () {
    expect(Blade::render('<x-list data-test="the-list"><x-list.item href="/kids/7">Ben</x-list.item></x-list>'))
        ->toContain('data-test="the-list"')
        ->toContain('Ben');
});

it('renders an item’s leading, title, note, meta, end and sub', function () {
    $html = Blade::render(<<<'BLADE'
        <x-list.item href="/kids/7" data-test="a-kid">
            <x-slot:leading><span data-test="the-leading"></span></x-slot:leading>
            the title
            <x-slot:note><span data-test="the-note"></span></x-slot:note>
            <x-slot:meta>the meta</x-slot:meta>
            <x-slot:end>the end</x-slot:end>
            <x-slot:sub>the sub</x-slot:sub>
        </x-list.item>
    BLADE);

    expect($html)
        ->toContain('data-test="a-kid"')
        ->toContain('data-test="the-leading"')
        ->toContain('the title')
        ->toContain('data-test="the-note"')
        ->toContain('the meta')
        ->toContain('the end')
        ->toContain('the sub');
});

it('links an item with an href across the row and ends it in a chevron', function () {
    expect(Blade::render('<x-list.item href="/kids/7">Ben</x-list.item>'))
        ->toMatch('/<a[^>]*href="\/kids\/7"[^>]*data-row-link/')
        ->toContain('data-flux-icon');
});

it('opens a drawer from an item with a modal', function () {
    expect(Blade::render('<x-list.item modal="correction" wire:click="openCorrection(7)">Feed the dogs</x-list.item>'))
        ->toContain('x-on:click="$flux.modal(&#039;correction&#039;).show()"')
        ->toContain('wire:click="openCorrection(7)"');
});

it('renders a row link with neither href nor modal as a plain title', function () {
    expect(Blade::render('<x-row-link>Feed the dogs</x-row-link>'))
        ->toContain('Feed the dogs')
        ->not->toContain('data-row-link');
});

it('renders the chevron with its attributes', function () {
    expect(Blade::render('<x-chevron data-test="the-chevron" />'))->toContain('data-test="the-chevron"');
});
