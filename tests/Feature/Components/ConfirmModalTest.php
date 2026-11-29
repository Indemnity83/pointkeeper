<?php

use Illuminate\Support\Facades\Blade;

it('renders the confirm contract: heading, callout, body, result and a submit that repeats the verb', function () {
    $html = Blade::render(<<<'BLADE'
        <x-confirm-modal
            name="reverse-bounty"
            heading="Take “Wash the car” back from Ben?"
            callout="Ben’s other Points stay."
            confirm="Reverse"
            action="reverse"
        >
            <span data-test="the-body"></span>
            <x-slot:result>Ben loses 50 pts.</x-slot:result>
        </x-confirm-modal>
    BLADE);

    expect($html)
        ->toContain('data-modal="reverse-bounty"')
        ->toContain('Take “Wash the car” back from Ben?')
        ->toContain('data-test="confirm-callout"')
        ->toContain('wire:submit="reverse"')
        ->toContain('data-test="the-body"')
        ->toContain('data-test="confirm-result"')
        ->toMatch('/<button[^>]*type="submit"[^>]*data-test="confirm-button"/');
});

it('leaves out the callout and result when not given', function () {
    expect(Blade::render('<x-confirm-modal name="x" heading="Cancel it?" confirm="Cancel Bounty" action="cancel" variant="danger" />'))
        ->not->toContain('data-test="confirm-callout"')
        ->not->toContain('data-test="confirm-result"')
        ->toContain('wire:submit="cancel"');
});

it('can disable its confirm button', function () {
    expect(Blade::render('<x-confirm-modal name="x" heading="Record it" confirm="Record" action="record" :confirm-disabled="true" />'))
        ->toMatch('/<button[^>]*disabled[^>]*data-test="confirm-button"|<button[^>]*data-test="confirm-button"[^>]*disabled/');
});
