<?php

use Illuminate\Support\Facades\Blade;

it('renders the band’s heading and buttons, with its attributes', function () {
    $html = Blade::render(<<<'BLADE'
        <x-section-band heading="Adjustments" data-test="the-band">
            <button wire:click="openAdjustment" data-test="add-adjustment">Adjustment</button>
        </x-section-band>
    BLADE);

    expect($html)
        ->toContain('data-test="the-band"')
        ->toMatch('/<h2[^>]*>\s*Adjustments\s*<\/h2>/')
        ->toContain('<button wire:click="openAdjustment" data-test="add-adjustment">Adjustment</button>');
});
