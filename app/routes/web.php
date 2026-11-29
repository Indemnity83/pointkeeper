<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::today')->name('today');
Route::livewire('/chores', 'pages::chores.index')->name('chores.index');
Route::livewire('/kids', 'pages::kids.index')->name('kids.index');
Route::livewire('/kids/{kid:slug}', 'pages::kids.show')->name('kids.show');
Route::livewire('/bounties', 'pages::bounties.index')->name('bounties.index');
Route::livewire('/days-off', 'pages::days-off.index')->name('days-off.index');
Route::livewire('/settings', 'pages::settings')->name('settings');
