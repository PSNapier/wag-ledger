<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::livewire('yard/{groupId?}', 'pages::yard.index')->name('yard');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
