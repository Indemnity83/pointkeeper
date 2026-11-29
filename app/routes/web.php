<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::today')->name('today');
Route::livewire('/days-off', 'pages::days-off.index')->name('days-off.index');
