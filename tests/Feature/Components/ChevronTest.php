<?php

use Illuminate\Support\Facades\Blade;

it('renders the chevron with its attributes', function () {
    expect(Blade::render('<x-chevron data-test="the-chevron" />'))
        ->toContain('data-flux-icon')
        ->toContain('data-test="the-chevron"');
});
