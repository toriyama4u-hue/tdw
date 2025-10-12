<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureConsumer;
use App\Http\Controllers\ConsumerPortal\ConsumerDashboardController;
use App\Http\Controllers\ConsumerPortal\ConsumerBillsController;
use App\Http\Controllers\ConsumerPortal\ConsumerUsageController;
use App\Http\Controllers\ConsumerPortal\ConsumerNotificationsController;
use App\Http\Controllers\ConsumerPortal\ConsumerProfileController;

Route::name('consumer.')->middleware([EnsureConsumer::class])->group(function () {
    Route::get('/', [ConsumerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/feed', [ConsumerDashboardController::class, 'feed'])->name('dashboard.feed');
    Route::get('/bills', [ConsumerBillsController::class, 'index'])->name('bills.index');
    Route::get('/usage', [ConsumerUsageController::class, 'index'])->name('usage.index');
    Route::get('/notifications', [ConsumerNotificationsController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [ConsumerNotificationsController::class, 'feed'])->name('notifications.feed');

    // Consumer profile management (avatar upload)
    Route::get('/profile', [ConsumerProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ConsumerProfileController::class, 'update'])->name('profile.update');
});
