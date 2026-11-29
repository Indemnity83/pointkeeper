<?php

use Illuminate\Support\Facades\Blade;

it('renders sections with each one’s heading, description, link and content', function () {
    $html = Blade::render(<<<'BLADE'
        <x-sections data-test="the-sections">
            <x-section heading="Rewards" description="How Points turn into dollars." data-test="rewards">
                <x-slot:link><span data-test="the-link"></span></x-slot:link>
                <span data-test="the-content"></span>
            </x-section>
        </x-sections>
    BLADE);

    expect($html)
        ->toContain('data-test="the-sections"')
        ->toContain('data-test="rewards"')
        ->toContain('Rewards')
        ->toContain('How Points turn into dollars.')
        ->toContain('data-test="the-link"')
        ->toContain('data-test="the-content"');
});
