<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('admin/locations', 'pages::admin.locations.index')->name('admin.locations');
    Route::livewire('admin/users', 'pages::admin.users.index')->name('admin.users');
    Route::livewire('admin/roles', 'pages::admin.roles.index')->name('admin.roles');
    Route::livewire('admin/room-types', 'pages::admin.room-types.index')->name('admin.room-types');
    Route::livewire('admin/rooms', 'pages::admin.rooms.index')->name('admin.rooms');
    Route::livewire('admin/compatibility-groups', 'pages::admin.compatibility-groups.index')->name('admin.compatibility-groups');
    Route::livewire('admin/playtime-rules', 'pages::admin.playtime-rules.index')->name('admin.playtime-rules');
    Route::livewire('admin/playtime-addons', 'pages::admin.playtime-addons.index')->name('admin.playtime-addons');
    Route::livewire('admin/skip-reasons', 'pages::admin.skip-reasons.index')->name('admin.skip-reasons');
    Route::livewire('admin/csv-upload', 'pages::admin.csv-upload.index')->name('admin.csv-upload');
    Route::livewire('admin/roster', 'pages::admin.roster.index')->name('admin.roster');
    Route::livewire('admin/history', 'pages::admin.history.index')->name('admin.history');
});
