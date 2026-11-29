<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the blank app layout with Flux and the theme', function () {
    $this->asParent()
        ->get('/')
        ->assertOk()
        ->assertSee('<title>Pointkeeper</title>', escape: false)
        ->assertSee('flux.js')
        ->assertSee('data-flux-main', escape: false);
});
