<?php

use App\Models\Kid;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('gives a new Kid a slug of lowercase letters, digits and underscores, because Home Assistant object ids allow nothing else', function (string $name, string $slug) {
    $kid = Kid::factory()->create(['name' => $name]);

    expect($kid->slug)->toBe($slug);
})->with([
    'two words' => ['Ben Ross', 'ben_ross'],
    'a hyphenated name' => ['Mary-Jane', 'mary_jane'],
    'an accented name' => ['Zoë', 'zoe'],
]);

it('gives a second Kid with the same name a different slug', function () {
    Kid::factory()->create(['name' => 'Sam']);

    $second = Kid::factory()->create(['name' => 'Sam']);

    expect($second->slug)->toBe('sam_2');
});

it('keeps a Kid\'s slug when they are renamed, because it is in the MQTT topics', function () {
    $kid = Kid::factory()->create(['name' => 'Ben']);

    $kid->update(['name' => 'Benjamin']);

    expect($kid->fresh()->slug)->toBe('ben');
});

it('archives a Kid, taking them out of the active Kids', function () {
    $kid = Kid::factory()->create();

    $kid->archive();

    expect($kid->fresh()->isArchived())->toBeTrue()
        ->and(Kid::active()->count())->toBe(0);
});
