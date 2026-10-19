<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/events');

Route::livewire('/events', 'pages::events.index')->name('events.index');
Route::livewire('/events/{event}', 'pages::events.show')->name('events.show');
Route::livewire('/participants', 'pages::participants.index')->name('participants.index');

