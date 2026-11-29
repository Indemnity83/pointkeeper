<?php

use Illuminate\Support\Facades\Blade;

it('shows a balance without a plus', function () {
    expect(Blade::render('<x-points :amount="25" data-test="the-points" />'))
        ->toContain('data-test="the-points"')
        ->toContain('25 pts')
        ->not->toContain('+25')
        ->not->toContain('data-negative');
});

it('shows a signed change with its plus', function () {
    expect(Blade::render('<x-points :amount="1" signed />'))->toContain('+1 pt');
});

it('marks a figure below zero, with its minus sign', function () {
    expect(Blade::render('<x-points :amount="-40" signed />'))
        ->toContain('−40 pts')
        ->toContain('data-negative');
});
