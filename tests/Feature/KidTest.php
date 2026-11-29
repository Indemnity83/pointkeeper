<?php

use App\Models\Kid;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('gives a new Kid a slug from their name', function () {
    $kid = Kid::factory()->create(['name' => 'Ben Ross']);

    expect($kid->slug)->toBe('ben-ross');
});

it('gives a second Kid with the same name a different slug', function () {
    Kid::factory()->create(['name' => 'Sam']);

    $second = Kid::factory()->create(['name' => 'Sam']);

    expect($second->slug)->toBe('sam-2');
});

it('keeps a Kid\'s slug when they are renamed, because it is in the MQTT topics', function () {
    $kid = Kid::factory()->create(['name' => 'Ben']);

    $kid->update(['name' => 'Benjamin']);

    expect($kid->fresh()->slug)->toBe('ben');
});
