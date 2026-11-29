<?php

use Illuminate\Support\Facades\Blade;

it('renders a page with its header and content', function () {
    $html = Blade::render(<<<'BLADE'
        <x-page data-test="the-page">
            <x-slot:header>
                <x-page-header title="Today" meta="Saturday, November 28">
                    <x-slot:badge><span data-test="the-badge"></span></x-slot:badge>
                    <x-slot:action><button data-test="the-action"></button></x-slot:action>
                </x-page-header>
            </x-slot:header>
            the page’s content
        </x-page>
    BLADE);

    expect($html)
        ->toContain('data-test="the-page"')
        ->toContain('Today')
        ->toContain('Saturday, November 28')
        ->toContain('data-test="the-badge"')
        ->toContain('data-test="the-action"')
        ->toContain('the page’s content');
});

it('leaves out a header’s meta and action when it has none', function () {
    expect(Blade::render('<x-page-header title="Today" />'))
        ->toContain('Today')
        ->not->toContain('data-flux-text');
});

it('renders a section heading with its description', function () {
    expect(Blade::render('<x-section-heading heading="Recent days" description="The last week’s chores." data-test="the-heading" />'))
        ->toContain('data-test="the-heading"')
        ->toContain('Recent days')
        ->toContain('The last week’s chores.');
});

it('renders a section band with its name and its adds', function () {
    expect(Blade::render('<x-section-band heading="Ledger" data-test="the-band"><button data-test="the-add"></button></x-section-band>'))
        ->toContain('data-test="the-band"')
        ->toContain('Ledger')
        ->toContain('data-test="the-add"');
});

it('renders an empty state with its heading, and its text and add when given', function () {
    expect(Blade::render('<x-empty-state heading="No kids yet" text="Each kid shows here."><button data-test="the-add"></button></x-empty-state>'))
        ->toContain('No kids yet')
        ->toContain('Each kid shows here.')
        ->toContain('data-test="the-add"')
        ->and(Blade::render('<x-empty-state heading="No kids yet" />'))
        ->toContain('No kids yet')
        ->not->toContain('data-flux-text');
});
