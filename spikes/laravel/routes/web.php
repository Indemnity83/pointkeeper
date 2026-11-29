<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');
Route::get('/up-full', function () {
    // Liveness for BOTH processes: web answering + listener heartbeat fresh.
    $age = time() - (@filemtime(config('choreops.heartbeat_file')) ?: 0);

    return response()->json(['listener_heartbeat_age' => $age], $age < 3 * config('choreops.tick_seconds') ? 200 : 503);
});
