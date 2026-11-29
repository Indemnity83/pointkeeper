<?php

use Illuminate\Support\Facades\Blade;

it('renders its heading and description, with its attributes', function () {
    expect(Blade::render('<x-section-heading heading="This week" description="Points earned each day." data-test="the-heading" />'))
        ->toContain('data-test="the-heading"')
        ->toContain('This week')
        ->toContain('Points earned each day.');
});

it('renders with only its heading', function () {
    expect(Blade::render('<x-section-heading heading="This week" />'))->toContain('This week');
});
