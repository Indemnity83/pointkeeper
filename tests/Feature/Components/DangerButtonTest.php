<?php

use Illuminate\Support\Facades\Blade;

it('is a button with its attributes', function () {
    expect(Blade::render('<x-danger-button wire:click="confirmRemove" data-test="remove">Remove</x-danger-button>'))
        ->toMatch('/<button[^>]*wire:click="confirmRemove"/')
        ->toContain('data-test="remove"')
        ->toContain('Remove');
});

it('can be disabled', function () {
    expect(Blade::render('<x-danger-button disabled>Delete</x-danger-button>'))
        ->toMatch('/<button[^>]*disabled/');
});
