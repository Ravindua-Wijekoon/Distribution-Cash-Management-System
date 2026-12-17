<?php

use App\Http\Controllers\Auth\VerifyEmailController;
use App\Livewire\Auth\Login;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

/*
 * Self-service signup and password reset are intentionally disabled — accounts
 * are created by an administrator under Users. Logout lives in web.php.
 */
Route::middleware('guest')->group(function () {
    Route::get('login', Login::class)->name('login');
});

Route::middleware('auth')->group(function () {
    Volt::route('verify-email', 'pages.auth.verify-email')
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Volt::route('confirm-password', 'pages.auth.confirm-password')
        ->name('password.confirm');
});
