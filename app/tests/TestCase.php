<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Send the header Traefik's Authentik forward-auth adds, as the named Parent.
     */
    protected function asParent(string $username = 'parent'): static
    {
        return $this->withHeader(config('auth.trusted_header'), $username);
    }
}
