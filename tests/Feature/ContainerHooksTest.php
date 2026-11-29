<?php

use Illuminate\Support\Facades\Artisan;

// The image's healthchecks and second compose service lean on these: `web`
// is healthy when /up answers, and `listener` runs `php artisan mqtt:listen`.

it('answers the health check on /up', function () {
    $this->get('/up')->assertOk();
});

it('registers the mqtt:listen command the listener service runs', function () {
    expect(Artisan::all())->toHaveKey('mqtt:listen');
});
