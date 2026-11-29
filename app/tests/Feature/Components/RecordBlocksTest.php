<?php

use Illuminate\Support\Facades\Blade;

it('renders a group with its heading, band, block and footer', function () {
    $html = Blade::render(<<<'BLADE'
        <x-group heading="Details" data-test="the-group">
            <x-slot:band><span data-test="the-band"></span></x-slot:band>
            the block
            <x-slot:footer><span data-test="the-footer"></span></x-slot:footer>
        </x-group>
    BLADE);

    expect($html)
        ->toContain('data-test="the-group"')
        ->toContain('Details')
        ->toContain('data-test="the-band"')
        ->toContain('the block')
        ->toContain('data-test="the-footer"');
});

it('renders a group without a footer when none is given', function () {
    expect(Blade::render('<x-group heading="Details">the block</x-group>'))->not->toContain('data-footer');
});

it('renders a table row that opens something, with its cells and attributes', function () {
    $html = Blade::render(<<<'BLADE'
        <flux:table><flux:table.rows>
            <x-link-row data-test="the-row"><flux:table.cell><x-row-link href="/kids/ben">Ben</x-row-link></flux:table.cell></x-link-row>
        </flux:table.rows></flux:table>
    BLADE);

    expect($html)
        ->toContain('data-test="the-row"')
        ->toContain('href="/kids/ben"')
        ->toContain('data-row-link');
});

it('renders details with each item’s label, value and action', function () {
    $html = Blade::render(<<<'BLADE'
        <x-details inset data-test="the-details">
            <x-details.item label="Color">
                Teal
                <x-slot:action><span data-test="the-action"></span></x-slot:action>
            </x-details.item>
        </x-details>
    BLADE);

    expect($html)
        ->toContain('data-test="the-details"')
        ->toContain('Color')
        ->toContain('Teal')
        ->toContain('data-test="the-action"');
});
