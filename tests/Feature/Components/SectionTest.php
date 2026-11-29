<?php

use Illuminate\Support\Facades\Blade;

it('renders a section with only its heading and content', function () {
    expect(Blade::render('<x-section heading="On the Board" data-test="the-section"><span data-test="the-content"></span></x-section>'))
        ->toContain('data-test="the-section"')
        ->toContain('On the Board')
        ->toContain('data-test="the-content"');
});
