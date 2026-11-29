<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the Parent Admin shell with a nav of every screen', function () {
    $response = $this->asParent()
        ->get('/')
        ->assertOk()
        ->assertSee('href="'.route('today').'"', escape: false);

    foreach (['today', 'chores.index', 'kids.index', 'bounties.index', 'days-off.index', 'settings'] as $screen) {
        $response->assertSee('data-test="nav-'.$screen.'"', escape: false);
    }
});

it('names the signed-in Parent from Authentik', function () {
    $this->asParent('kristin')
        ->withHeader('X-authentik-name', 'Kristin Klaus')
        ->get('/')
        ->assertOk()
        ->assertSee('Kristin Klaus');
});
