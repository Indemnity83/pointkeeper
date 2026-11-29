<?php

it('renders the blank app layout with Flux and the theme', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<title>Pointkeeper</title>', escape: false)
        ->assertSee('flux.js')
        ->assertSee('data-flux-main', escape: false);
});
