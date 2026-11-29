<?php

use Illuminate\Support\Facades\Blade;

it('shows the value it is given, with its attributes', function () {
    expect(Blade::render('<x-count value="4/6" data-test="the-count" />'))
        ->toContain('data-test="the-count"')
        ->toContain('4/6');
});

it('still shows a count of zero', function () {
    expect(Blade::render('<x-count :value="0" data-test="the-count" />'))
        ->toMatch('/data-test="the-count"[^>]*>\s*0\s*</');
});
