<?php

use App\Support\Money;
use Illuminate\Support\Facades\Blade;

it('formats integer cents as dollars', function (int $cents, string $shown) {
    expect(Money::format($cents))->toBe($shown);
})->with([
    [0, '$0.00'],
    [500, '$5.00'],
    [123456, '$1,234.56'],
    [-250, '−$2.50'],
]);

it('renders an amount in tabular figures', function () {
    expect(Blade::render('<x-money :amount="1500" data-test="the-money" />'))
        ->toContain('data-test="the-money"')
        ->toContain('$15.00');
});
