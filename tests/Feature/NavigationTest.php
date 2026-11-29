<?php

use App\Models\Chore;
use App\Models\Kid;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders every admin page in the nav', function (string $route) {
    $this->asParent()
        ->get(route($route))
        ->assertOk()
        ->assertSee('data-test="nav-'.$route.'"', escape: false);
})->with(['today', 'chores.index', 'kids.index', 'bounties.index', 'days-off.index', 'settings']);

it('renders every admin page with a Kid and a Chore on it', function (string $route) {
    $kid = Kid::factory()->create();
    Chore::factory()->create();

    $this->asParent()->get(route($route))->assertOk();
    $this->asParent()->get(route('kids.show', $kid))->assertOk();
})->with(['today', 'chores.index', 'kids.index', 'bounties.index', 'days-off.index', 'settings']);
