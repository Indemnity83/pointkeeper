<?php

use Illuminate\Support\Facades\Blade;

it('is a flyout modal with its heading, description, leading, actions and content', function () {
    $html = Blade::render(<<<'BLADE'
        <x-drawer name="correction" heading="Correct “Feed the dogs”" data-test="the-drawer">
            <x-slot:leading><span data-test="the-leading"></span></x-slot:leading>
            <x-slot:description>Ben · Friday</x-slot:description>
            <x-slot:actions><span data-test="the-actions"></span></x-slot:actions>
            <span data-test="the-content"></span>
        </x-drawer>
    BLADE);

    expect($html)
        ->toContain('data-modal="correction"')
        ->toContain('data-flux-flyout')
        ->toContain('data-test="the-drawer"')
        ->toContain('Correct “Feed the dogs”')
        ->toContain('Ben · Friday')
        ->toContain('data-test="the-leading"')
        ->toContain('data-test="the-actions"')
        ->toContain('data-test="the-content"')
        ->toContain('data-flux-modal-close');
});

it('has a form, and a footer with a start and a Cancel that closes it', function () {
    $html = Blade::render(<<<'BLADE'
        <x-drawer.form wire:submit="correct">
            <x-drawer.footer>
                <x-slot:start><span data-test="the-start"></span></x-slot:start>
                <x-drawer.cancel />
                <button type="submit" data-test="the-submit"></button>
            </x-drawer.footer>
        </x-drawer.form>
    BLADE);

    expect($html)
        ->toContain('wire:submit="correct"')
        ->toContain('data-test="the-start"')
        ->toContain('data-test="the-submit"')
        ->toContain('data-flux-modal-close');
});
