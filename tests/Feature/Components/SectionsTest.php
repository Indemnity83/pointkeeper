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

it('renders a form’s fields and its actions', function () {
    $html = Blade::render(<<<'BLADE'
        <x-fields data-test="the-fields">
            <span data-test="a-field"></span>
            <x-fields.actions data-test="the-actions"><button>Save</button></x-fields.actions>
        </x-fields>
    BLADE);

    expect($html)
        ->toContain('data-test="the-fields"')
        ->toContain('data-test="a-field"')
        ->toContain('data-test="the-actions"')
        ->toContain('<button>Save</button>');
});
