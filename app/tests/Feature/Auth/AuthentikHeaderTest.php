<?php

use App\Models\HouseholdParent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    Route::middleware('web')->get('/_test/whoami', fn () => auth()->user()?->username);
});

it('authenticates the Parent named in the Authentik header', function () {
    $this->asParent('kyle')
        ->get('/_test/whoami')
        ->assertOk()
        ->assertSeeText('kyle');
});

it('refuses a web request without the Authentik header', function () {
    $this->get('/_test/whoami')->assertUnauthorized();
    $this->get('/')->assertUnauthorized();
});

it('answers the health check without the Authentik header', function () {
    $this->get('/up')->assertOk();
});

it('creates a Parent the first time their username is seen, and only once', function () {
    $this->asParent('kyle')
        ->withHeader('X-authentik-name', 'Kyle Klaus')
        ->withHeader('X-authentik-email', 'kyle@example.com')
        ->get('/_test/whoami')
        ->assertOk();

    $this->asParent('kyle')->get('/_test/whoami')->assertOk();

    expect(HouseholdParent::where('username', 'kyle')->sole())
        ->name->toBe('Kyle Klaus')
        ->email->toBe('kyle@example.com');
});

it('names a new Parent by their username when Authentik sends no name', function () {
    $this->asParent('kyle')->get('/_test/whoami')->assertOk();

    expect(HouseholdParent::sole())
        ->name->toBe('kyle')
        ->email->toBeNull();
});

it('reads the username from the configured trusted header', function () {
    config(['auth.trusted_header' => 'X-Remote-User']);

    $this->withHeader('X-Remote-User', 'kyle')
        ->get('/_test/whoami')
        ->assertSeeText('kyle');

    $this->flushHeaders()
        ->withHeader('X-authentik-username', 'kyle')
        ->get('/_test/whoami')
        ->assertUnauthorized();
});

it('stands in the dev Parent for a headerless request in local', function () {
    app()['env'] = 'local';
    config(['auth.dev_parent' => 'dev']);

    $this->get('/_test/whoami')->assertSeeText('dev');
});

it('ignores the dev Parent outside local', function () {
    config(['auth.dev_parent' => 'dev']);

    $this->get('/_test/whoami')->assertUnauthorized();
});
