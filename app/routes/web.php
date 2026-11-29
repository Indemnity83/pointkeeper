<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::today')->name('today');
Route::livewire('/kids', 'pages::kids.index')->name('kids.index');
Route::livewire('/kids/{kid:slug}', 'pages::kids.show')->name('kids.show');
