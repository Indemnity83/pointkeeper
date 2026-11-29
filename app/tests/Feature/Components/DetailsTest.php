<?php

use Illuminate\Support\Facades\Blade;

it('renders a description list of labels, values and row actions', function () {
    $html = Blade::render(<<<'BLADE'
        <x-details data-test="the-details">
            <x-details.item label="Last heartbeat" data-test="a-row">
                Sat, Nov 28
                <x-slot:action><span data-test="the-action"></span></x-slot:action>
            </x-details.item>
        </x-details>
    BLADE);

    expect($html)
        ->toMatch('/<dl[^>]*data-test="the-details"/')
        ->toContain('data-test="a-row"')
        ->toMatch('/<dt[^>]*>\s*Last heartbeat\s*<\/dt>/')
        ->toContain('Sat, Nov 28')
        ->toContain('data-test="the-action"');
});
