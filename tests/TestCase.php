<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    /**
     * Send the header Traefik's Authentik forward-auth adds, as the named Parent.
     */
    protected function asParent(string $username = 'parent'): static
    {
        return $this->withHeader(config('auth.trusted_header'), $username);
    }
}
