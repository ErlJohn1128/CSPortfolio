<?php

use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::view('settings/profile', 'auth.settings', ['section' => 'profile'])->name('profile.edit');
    Route::patch('settings/profile', [SettingsController::class, 'updateProfile'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('settings/appearance', 'auth.settings', ['section' => 'appearance'])->name('appearance.edit');
    Route::view('settings/security', 'auth.settings', ['section' => 'security'])->name('security.edit');
    Route::put('settings/security', [SettingsController::class, 'updatePassword'])->name('security.update');
    Route::delete('settings/profile', [SettingsController::class, 'deleteAccount'])->name('profile.destroy');
});
