<?php

use App\Http\Middleware\LocalAccountOnly;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/security');

    Route::livewire('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([LocalAccountOnly::class, 'password.confirm'])
        ->name('security.edit');
});
