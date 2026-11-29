<?php

use Illuminate\Support\Facades\Blade;

it('names an action button by its label, so its square on a phone is named', function () {
    expect(Blade::render('<x-action-button icon="plus" data-test="the-add">Add a kid</x-action-button>'))
        ->toContain('data-test="the-add"')
        ->toContain('aria-label="Add a kid"')
        ->toContain('Add a kid');
});

it('renders a drag handle that starts a drag and is named for reordering', function () {
    expect(Blade::render('<x-drag-handle wire:sort:handle />'))
        ->toContain('wire:sort:handle')
        ->toContain('data-drag-handle')
        ->toContain('aria-label="'.__('Drag to reorder').'"');
});

it('passes a danger button’s attributes to the button', function () {
    expect(Blade::render('<x-danger-button wire:click="confirmArchive">Archive</x-danger-button>'))
        ->toContain('wire:click="confirmArchive"')
        ->toContain('Archive');
});

it('submits a confirm modal to its action, with its heading, body, result and verb', function () {
    $html = Blade::render(<<<'BLADE'
        <x-confirm-modal name="archive-kid" heading="Archive Ben?" confirm="Archive Ben" action="archive" callout="Ben’s Ledger is kept.">
            the body
            <x-slot:result>the result</x-slot:result>
        </x-confirm-modal>
    BLADE);

    expect($html)
        ->toContain('wire:submit="archive"')
        ->toContain('Archive Ben?')
        ->toContain('the body')
        ->toContain('data-test="confirm-callout"')
        ->toContain('data-test="confirm-result"')
        ->toContain('data-test="confirm-button"');
});
