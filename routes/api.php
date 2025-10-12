<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TagLookupController;
use App\Http\Controllers\Api\MeterReadingsController;
use App\Http\Controllers\Api\AssignmentsController;
use App\Http\Controllers\Api\AuthTokensController;
use App\Http\Controllers\Api\IssuedConsumersController;
use App\Http\Controllers\Api\RegisterController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Sanctum personal access token protected endpoints for the Meter Reader app.
| Create tokens per meter reader user (role = 'meter_reader') and use them
| in the Flutter app via the Authorization: Bearer <token> header.
|
*/

 // Login alias (accepts username or login) and Token issuance for meter_reader (no auth)
 Route::post('/login', [AuthTokensController::class, 'store'])->name('api.login');
 Route::post('/tokens', [AuthTokensController::class, 'store'])->name('api.tokens.store');

 // Registration: create meter_reader user and auto-issue token (no auth)
 Route::post('/register', [RegisterController::class, 'store'])->name('api.register');

 // Sanctum CSRF cookie route for SPA authentication
 Route::get('/sanctum/csrf-cookie', function () {
     return response()->json(['message' => 'CSRF cookie set']);
 })->middleware('web');

Route::middleware('auth:sanctum')->group(function () {
    // Identify consumer and meter by Tag Number
    Route::get('/tags/{tag}', [TagLookupController::class, 'show'])->name('api.tags.show');
    Route::get('/tags/{tag}/show', [TagLookupController::class, 'show'])->name('api.tags.show_by_tag');

    // Get last validated reading for a meter (by meter_id or tag)
    Route::get('/meter-readings/last', [MeterReadingsController::class, 'last'])->name('api.meter_readings.last');
    Route::get('/meter-readings/latest', [MeterReadingsController::class, 'latest'])->name('api.meter_readings.latest');
    Route::get('/meter-readings', [MeterReadingsController::class, 'index'])->name('api.meter_readings.index');

    // Submit a new reading (pending verification)
    Route::post('/meter-readings', [MeterReadingsController::class, 'store'])->name('api.meter_readings.store');

    // List meters assigned to the current meter reader
    Route::get('/assignments', [AssignmentsController::class, 'index'])->name('api.assignments.index');

    // Issued consumers list (search by name/account/tag, pagination, optional assigned scoping)
    Route::get('/consumers/issued', [IssuedConsumersController::class, 'index'])->name('api.consumers.issued');
    Route::get('/consumers', [\App\Http\Controllers\Api\ConsumerController::class, 'sync'])->name('api.consumers.index');
    Route::get('/consumers/sync', [\App\Http\Controllers\Api\ConsumerController::class, 'sync'])->name('api.consumers.sync');

    // Billing sync for mobile app
    Route::get('/billing/sync', [\App\Http\Controllers\Api\BillingController::class, 'sync'])->name('api.billing.sync');

    Route::delete('/tokens/current', [AuthTokensController::class, 'destroy'])->name('api.tokens.destroy');

    // Simple auth check
    Route::get('/me', function (Request $request) {
        return $request->user();
    })->name('api.me');
});
