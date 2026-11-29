<?php

use Illuminate\Support\Facades\Blade;

it('is a button named by its label, with its icon and attributes', function () {
    expect(Blade::render('<x-action-button icon="plus" wire:click="openPost" data-test="post-bounty">Post a Bounty</x-action-button>'))
        ->toMatch('/<button[^>]*aria-label="Post a Bounty"/')
        ->toContain('wire:click="openPost"')
        ->toContain('data-test="post-bounty"')
        ->toContain('data-flux-icon');
});

it('is a link when given an href', function () {
    expect(Blade::render('<x-action-button icon="plus" href="/chores/create">Add a chore</x-action-button>'))
        ->toMatch('/<a[^>]*href="\/chores\/create"/');
});

it('takes its aria-label from the label without its markup', function () {
    expect(Blade::render('<x-action-button icon="plus">  <span>Add a kid</span> </x-action-button>'))
        ->toContain('aria-label="Add a kid"');
});
