<?php

use App\Models\HouseholdParent;
use App\Models\Kid;
use Illuminate\Support\Facades\Blade;

it('shows a kid’s own avatar', function () {
    $kid = new Kid(['name' => 'Ben', 'avatar' => '🦖']);

    expect(Blade::render('<x-avatar :user="$kid" data-test="the-avatar" />', ['kid' => $kid]))
        ->toContain('data-test="the-avatar"')
        ->toContain('🦖');
});

it('shows a parent’s initials', function () {
    $parent = new HouseholdParent(['name' => 'Kristin Klaus']);

    expect(Blade::render('<x-avatar :user="$parent" />', ['parent' => $parent]))->toContain('KK');
});
