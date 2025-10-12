<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ConsumerPortal\Auth\ConsumerAuthenticatedSessionController;
use App\Http\Controllers\ConsumerPortal\Auth\ConsumerRegisteredUserController;

// Guest-only consumer auth
Route::name('consumer.')->middleware('guest:consumer')->group(function () {
    Route::get('/login', [ConsumerAuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [ConsumerAuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');

    Route::get('/register', [ConsumerRegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [ConsumerRegisteredUserController::class, 'store'])->name('register.store');
});

// Authenticated consumer logout
Route::name('consumer.')->middleware('auth:consumer')->group(function () {
    Route::post('/logout', [ConsumerAuthenticatedSessionController::class, 'destroy'])->name('logout');
});
