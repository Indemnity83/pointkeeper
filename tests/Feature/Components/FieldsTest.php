<?php

use Illuminate\Support\Facades\Blade;

it('renders a form’s fields and its actions', function () {
    $html = Blade::render(<<<'BLADE'
        <x-fields data-test="the-fields">
            <span data-test="a-field"></span>
            <x-fields.actions data-test="the-actions"><button type="submit" data-test="save">Save</button></x-fields.actions>
        </x-fields>
    BLADE);

    expect($html)
        ->toContain('data-test="the-fields"')
        ->toContain('data-test="a-field"')
        ->toContain('data-test="the-actions"')
        ->toContain('<button type="submit" data-test="save">Save</button>');
});

it('leaves the form to its caller', function () {
    expect(Blade::render('<x-fields><span></span></x-fields>'))->not->toContain('<form');
});
