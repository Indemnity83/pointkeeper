<?php

use Illuminate\Support\Facades\Blade;

it('renders each item as a label and its value', function () {
    $html = Blade::render(<<<'BLADE'
        <x-details data-test="the-details">
            <x-details.item label="Expires after" data-test="expires">Tuesday, Dec 1</x-details.item>
            <x-details.item label="Taken by">Ben</x-details.item>
        </x-details>
    BLADE);

    expect($html)
        ->toContain('data-test="the-details"')
        ->toContain('data-test="expires"')
        ->toContain('Expires after')
        ->toContain('Tuesday, Dec 1')
        ->toContain('Taken by')
        ->toContain('Ben');
});

it('renders an item’s action at the row’s end', function () {
    expect(Blade::render(<<<'BLADE'
        <x-details.item label="Points">
            50 pts
            <x-slot:action><a href="/bounties" data-test="edit-points">Edit</a></x-slot:action>
        </x-details.item>
    BLADE))
        ->toContain('50 pts')
        ->toContain('<a href="/bounties" data-test="edit-points">Edit</a>');
});
