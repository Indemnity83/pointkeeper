<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::today')->name('today');
Route::livewire('/bounties', 'pages::bounties.index')->name('bounties.index');
Route::livewire('/settings', 'pages::settings')->name('settings');
