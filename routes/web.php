<?php

use App\Http\Controllers\ConsumersController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecordsController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\AnnouncementsAdminController;
use App\Http\Controllers\BarangaysController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Admin\MeterReaderController;
use App\Http\Controllers\Admin\MeterReaderAssignmentController;
use App\Http\Controllers\Admin\ReadingApprovalsController;
use App\Http\Controllers\Admin\BillsController;
use App\Http\Controllers\SearchController;

use App\Http\Controllers\ConsumerPortal\ConsumerDashboardController;
use App\Http\Controllers\ConsumerPortal\ConsumerBillsController;
use App\Http\Controllers\ConsumerPortal\ConsumerUsageController;
use App\Http\Controllers\ConsumerPortal\ConsumerNotificationsController;
use App\Http\Controllers\ConsumerPortal\ConsumerProfileController;
use App\Http\Middleware\EnsureConsumer;
use App\Http\Controllers\ConsumerPortal\Auth\ConsumerAuthenticatedSessionController;
use App\Http\Controllers\ConsumerPortal\Auth\ConsumerRegisteredUserController;

// Debug route to check domain detection (available on all domains)
Route::get('/debug-domain', function () {
    return response()->json([
        'host' => request()->getHost(),
        'domain_config' => [
            'admin' => config('app.admin_domain'),
            'consumer' => config('app.consumer_domain'),
        ],
        'is_consumer_domain' => request()->getHost() === config('app.consumer_domain'),
        'is_admin_domain' => request()->getHost() === config('app.admin_domain'),
        'current_portal' => config('app.current_portal'),
        'is_consumer_portal' => config('app.is_consumer_portal'),
        'app_env' => config('app.env'),
        'current_route' => request()->route() ? request()->route()->getName() : 'none',
    ]);
});

// Consumer Portal Routes
Route::domain(config('app.consumer_domain'))
    ->middleware(['web'])
    ->name('consumer.')
    ->group(function () {
        // Consumer authentication routes
        Route::middleware('guest:consumer')->group(function () {
            Route::get('/login', [ConsumerAuthenticatedSessionController::class, 'create'])->name('login');
            Route::post('/login', [ConsumerAuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
            Route::get('/register', [ConsumerRegisteredUserController::class, 'create'])->name('register');
            Route::post('/register', [ConsumerRegisteredUserController::class, 'store'])->name('register.store');
        });

        // Consumer authenticated routes
        Route::middleware([EnsureConsumer::class])->group(function () {
            Route::get('/', [ConsumerDashboardController::class, 'index'])->name('dashboard');
            Route::get('/dashboard/feed', [ConsumerDashboardController::class, 'feed'])->name('dashboard.feed');
            Route::get('/bills', [ConsumerBillsController::class, 'index'])->name('bills.index');
            Route::get('/usage', [ConsumerUsageController::class, 'index'])->name('usage.index');
            Route::get('/notifications', [ConsumerNotificationsController::class, 'index'])->name('notifications.index');
            Route::get('/notifications/feed', [ConsumerNotificationsController::class, 'feed'])->name('notifications.feed');
            Route::get('/profile', [ConsumerProfileController::class, 'edit'])->name('profile.edit');
            Route::post('/profile', [ConsumerProfileController::class, 'update'])->name('profile.update');
            Route::post('/logout', [ConsumerAuthenticatedSessionController::class, 'destroy'])->name('logout');
        });
    });

// Admin Portal Routes
Route::domain(config('app.admin_domain'))
    ->middleware(['web', 'auth'])
    ->group(function () {
        // Main admin routes
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        // Autosuggest endpoint for admin dashboard search fields
        Route::get('/suggest', [SearchController::class, 'suggest'])->name('suggest');

        // Records Module (Read-only archive)
        Route::prefix('records')->name('records.')->group(function () {
            Route::get('/', [RecordsController::class, 'index'])->name('index');
            Route::get('/consumers', [RecordsController::class, 'consumers'])->name('consumers');
            Route::get('/water-meters', [RecordsController::class, 'waterMeters'])->name('water_meters');
            Route::get('/meter-readings', [RecordsController::class, 'meterReadings'])->name('meter_readings');
            Route::get('/bills', [RecordsController::class, 'bills'])->name('bills');
            Route::get('/payments', [RecordsController::class, 'payments'])->name('payments');
            Route::get('/users', [RecordsController::class, 'users'])->name('users');
            Route::get('/barangays', [RecordsController::class, 'barangays'])->name('barangays');
            Route::get('/barangays/{barangay}', [RecordsController::class, 'barangayShow'])->name('barangays.show');
        });

        // Aliases for dashboard links (temporary mapped to Records pages)
        Route::get('/water-meters', [RecordsController::class, 'waterMeters'])->name('water_meters.index');
        Route::get('/meter-readings', [RecordsController::class, 'meterReadings'])->name('meter_readings.index');
        Route::get('/billing', [RecordsController::class, 'bills'])->name('billing.index');
        Route::get('/reports', [RecordsController::class, 'index'])->name('reports.index');

        // Users management
        Route::resource('users', UsersController::class)->except(['show'])->middleware('can:manage-users');

        // Meter Readers Admin module
        Route::middleware('can:manage-meter-readers')->group(function () {
            Route::resource('meter-readers', MeterReaderController::class);
            Route::post('meter-readers/{reader}/deactivate', [MeterReaderController::class, 'deactivate'])->name('meter_readers.deactivate');
            Route::post('meter-readers/{reader}/assign-meters', [MeterReaderAssignmentController::class, 'assignMeters'])->name('meter_readers.assign_meters');
            Route::post('meter-readers/{reader}/assign-from-available', [MeterReaderAssignmentController::class, 'assignFromAvailable'])->name('meter_readers.assign_from_available');
            Route::post('meter-readers/{reader}/assignments/{assignment}/close', [MeterReaderAssignmentController::class, 'close'])->name('meter_readers.assignments.close');
            Route::delete('meter-readers/{reader}/assignments/{assignment}', [MeterReaderAssignmentController::class, 'unassign'])->name('meter_readers.assignments.unassign');
            Route::post('meter-readers/{reader}/barangays', [MeterReaderController::class, 'attachBarangays'])->name('meter_readers.barangays.attach');
            Route::delete('meter-readers/{reader}/barangays/{barangay}', [MeterReaderController::class, 'detachBarangay'])->name('meter_readers.barangays.detach');
        });

        // Notifications module
        Route::get('/notifications', [NotificationsController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/ack', [NotificationsController::class, 'ack'])->name('notifications.ack');
        Route::post('/notifications/ack-all', [NotificationsController::class, 'ackAll'])->name('notifications.ack_all');

        // Admin Announcements
        Route::get('/announcements', [AnnouncementsAdminController::class, 'index'])->name('announcements.index');
        Route::post('/announcements', [AnnouncementsAdminController::class, 'store'])->name('announcements.store');

        // Admin approvals: meter readings
        Route::prefix('approvals')->name('approvals.')->middleware('can:manage-consumers')->group(function () {
            Route::get('/readings', [ReadingApprovalsController::class, 'index'])->name('readings.index');
            Route::post('/readings/{reading}/approve', [ReadingApprovalsController::class, 'approve'])->name('readings.approve');
            Route::post('/readings/{reading}/reject', [ReadingApprovalsController::class, 'reject'])->name('readings.reject');
        });

        // Issue Bills (manual)
        Route::middleware('can:manage-consumers')->group(function () {
            Route::get('/bills/select-consumer', [BillsController::class, 'selectConsumer'])->name('bills.select_consumer');
            Route::get('/bills/create', [BillsController::class, 'create'])->name('bills.create');
            Route::post('/bills', [BillsController::class, 'store'])->name('bills.store');
        });

        // Payment Processing
        Route::middleware('can:manage-consumers')->group(function () {
            Route::get('/payments/select-consumer', [\App\Http\Controllers\Admin\PaymentsController::class, 'selectConsumer'])->name('admin.payments.select_consumer');
            Route::get('/payments/create', [\App\Http\Controllers\Admin\PaymentsController::class, 'create'])->name('admin.payments.create');
            Route::post('/payments', [\App\Http\Controllers\Admin\PaymentsController::class, 'store'])->name('admin.payments.store');
        });

        // Manual Readings (admin input)
        Route::middleware('can:manage-consumers')->group(function () {
            Route::get('/readings/select-consumer', [\App\Http\Controllers\Admin\ManualReadingsController::class, 'selectConsumer'])->name('readings.manual.select_consumer');
            Route::get('/readings/create', [\App\Http\Controllers\Admin\ManualReadingsController::class, 'create'])->name('readings.manual.create');
            Route::post('/readings', [\App\Http\Controllers\Admin\ManualReadingsController::class, 'store'])->name('readings.manual.store');
            Route::get('/readings/{reading}/edit', [\App\Http\Controllers\Admin\ManualReadingsController::class, 'edit'])->name('readings.manual.edit');
            Route::patch('/readings/{reading}', [\App\Http\Controllers\Admin\ManualReadingsController::class, 'update'])->name('readings.manual.update');
        });

        // Consumers Module
        Route::resource('consumers', ConsumersController::class)->middleware('can:manage-consumers');
        Route::post('consumers/{consumer}/assign-meter', [ConsumersController::class, 'assignMeter'])->middleware('can:manage-consumers')->name('consumers.assign_meter');
        Route::delete('consumers/{consumer}/meters/{waterMeter}', [ConsumersController::class, 'removeMeter'])->middleware('can:manage-consumers')->name('consumers.remove_meter');
        Route::post('consumers/{consumer}/deactivate', [ConsumersController::class, 'deactivate'])->middleware('can:manage-consumers')->name('consumers.deactivate');
        Route::get('consumers/{consumer}/issue-ids', [ConsumersController::class, 'issueIdsForm'])->middleware('can:manage-consumers')->name('consumers.issue_ids.form');
        Route::post('consumers/{consumer}/issue-ids', [ConsumersController::class, 'issueIdsStore'])->middleware('can:manage-consumers')->name('consumers.issue_ids.store');
        Route::get('consumers/{consumer}/replace-tag', [ConsumersController::class, 'replaceTagForm'])->middleware('can:manage-consumers')->name('consumers.replace_tag.form');
        Route::post('consumers/{consumer}/replace-tag', [ConsumersController::class, 'replaceTagStore'])->middleware('can:manage-consumers')->name('consumers.replace_tag.store');

        // Barangays CRUD (Admin)
        Route::post('/barangays', [BarangaysController::class, 'store'])->name('barangays.store');
        Route::patch('/barangays/{barangay}', [BarangaysController::class, 'update'])->name('barangays.update');
        Route::delete('/barangays/{barangay}', [BarangaysController::class, 'destroy'])->name('barangays.destroy');
    });

// Admin authentication routes (main domain)
require __DIR__ . '/auth.php';

// Root route for local development (127.0.0.1:8000)
if (app()->environment('local')) {
    // Redirect root to admin dashboard for local development
    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    });
}

// Fallback routes for development (when domains don't match configured domains)
if (app()->environment('local')) {
    // Allow prefix-based access for development
    Route::prefix('consumer')->as('consumer.')->middleware('guest:consumer')->group(function () {
        Route::get('/login', [ConsumerAuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('/login', [ConsumerAuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
        Route::get('/register', [ConsumerRegisteredUserController::class, 'create'])->name('register');
        Route::post('/register', [ConsumerRegisteredUserController::class, 'store'])->name('register.store');
    });

    Route::prefix('consumer')->as('consumer.')->middleware('auth:consumer')->group(function () {
        Route::post('/logout', [ConsumerAuthenticatedSessionController::class, 'destroy'])->name('logout');
    });

    Route::prefix('consumer')->as('consumer.')->group(function () {
        Route::get('/', [ConsumerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/feed', [ConsumerDashboardController::class, 'feed'])->name('dashboard.feed');
        Route::get('/bills', [ConsumerBillsController::class, 'index'])->name('bills.index');
        Route::get('/usage', [ConsumerUsageController::class, 'index'])->name('usage.index');
        Route::get('/notifications', [ConsumerNotificationsController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/feed', [ConsumerNotificationsController::class, 'feed'])->name('notifications.feed');
        Route::get('/profile', [ConsumerProfileController::class, 'edit'])->name('profile.edit');
        Route::post('/profile', [ConsumerProfileController::class, 'update'])->name('profile.update');
    });

    // Admin fallback routes for local development (127.0.0.1:8000)
    Route::middleware(['web', 'auth'])->group(function () {
        // Main admin routes
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('admin.profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('admin.profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('admin.profile.destroy');

        // Autosuggest endpoint for admin dashboard search fields
        Route::get('/suggest', [SearchController::class, 'suggest'])->name('suggest');

        // Records Module (Read-only archive)
        Route::prefix('records')->name('records.')->group(function () {
            Route::get('/', [RecordsController::class, 'index'])->name('index');
            Route::get('/consumers', [RecordsController::class, 'consumers'])->name('consumers');
            Route::get('/water-meters', [RecordsController::class, 'waterMeters'])->name('water_meters');
            Route::get('/meter-readings', [RecordsController::class, 'meterReadings'])->name('meter_readings');
            Route::get('/bills', [RecordsController::class, 'bills'])->name('bills');
            Route::get('/payments', [RecordsController::class, 'payments'])->name('payments');
            Route::get('/users', [RecordsController::class, 'users'])->name('users');
            Route::get('/barangays', [RecordsController::class, 'barangays'])->name('barangays');
            Route::get('/barangays/{barangay}', [RecordsController::class, 'barangayShow'])->name('barangays.show');
        });

        // Aliases for dashboard links (temporary mapped to Records pages)
        Route::get('/water-meters', [RecordsController::class, 'waterMeters'])->name('water_meters.index');
        Route::get('/meter-readings', [RecordsController::class, 'meterReadings'])->name('meter_readings.index');
        Route::get('/billing', [RecordsController::class, 'bills'])->name('billing.index');
        Route::get('/reports', [RecordsController::class, 'index'])->name('reports.index');

        // Users management
        Route::resource('users', UsersController::class)->except(['show'])->middleware('can:manage-users');

        // Meter Readers Admin module
        Route::middleware('can:manage-meter-readers')->group(function () {
            Route::resource('meter-readers', MeterReaderController::class);
            Route::post('meter-readers/{reader}/deactivate', [MeterReaderController::class, 'deactivate'])->name('meter_readers.deactivate');
            Route::post('meter-readers/{reader}/assign-meters', [MeterReaderAssignmentController::class, 'assignMeters'])->name('meter_readers.assign_meters');
            Route::post('meter-readers/{reader}/assign-from-available', [MeterReaderAssignmentController::class, 'assignFromAvailable'])->name('meter_readers.assign_from_available');
            Route::post('meter-readers/{reader}/assignments/{assignment}/close', [MeterReaderAssignmentController::class, 'close'])->name('meter_readers.assignments.close');
            Route::delete('meter-readers/{reader}/assignments/{assignment}', [MeterReaderAssignmentController::class, 'unassign'])->name('meter_readers.assignments.unassign');
            Route::post('meter-readers/{reader}/barangays', [MeterReaderController::class, 'attachBarangays'])->name('meter_readers.barangays.attach');
            Route::delete('meter-readers/{reader}/barangays/{barangay}', [MeterReaderController::class, 'detachBarangay'])->name('meter_readers.barangays.detach');
        });

        // Notifications module
        Route::get('/notifications', [NotificationsController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/ack', [NotificationsController::class, 'ack'])->name('notifications.ack');
        Route::post('/notifications/ack-all', [NotificationsController::class, 'ackAll'])->name('notifications.ack_all');

        // Admin Announcements
        Route::get('/announcements', [AnnouncementsAdminController::class, 'index'])->name('announcements.index');
        Route::post('/announcements', [AnnouncementsAdminController::class, 'store'])->name('announcements.store');

        // Admin approvals: meter readings
        Route::prefix('approvals')->name('approvals.')->middleware('can:manage-consumers')->group(function () {
            Route::get('/readings', [ReadingApprovalsController::class, 'index'])->name('readings.index');
            Route::post('/readings/{reading}/approve', [ReadingApprovalsController::class, 'approve'])->name('readings.approve');
            Route::post('/readings/{reading}/reject', [ReadingApprovalsController::class, 'reject'])->name('readings.reject');
        });

        // Issue Bills (manual)
        Route::middleware('can:manage-consumers')->group(function () {
            Route::get('/bills/select-consumer', [BillsController::class, 'selectConsumer'])->name('bills.select_consumer');
            Route::get('/bills/create', [BillsController::class, 'create'])->name('bills.create');
            Route::post('/bills', [BillsController::class, 'store'])->name('bills.store');
        });

        // Payment Processing
        Route::middleware('can:manage-consumers')->group(function () {
            Route::get('/payments/select-consumer', [\App\Http\Controllers\Admin\PaymentsController::class, 'selectConsumer'])->name('admin.payments.select_consumer');
            Route::get('/payments/create', [\App\Http\Controllers\Admin\PaymentsController::class, 'create'])->name('admin.payments.create');
            Route::post('/payments', [\App\Http\Controllers\Admin\PaymentsController::class, 'store'])->name('admin.payments.store');
        });

        // Manual Readings (admin input)
        Route::middleware('can:manage-consumers')->group(function () {
            Route::get('/readings/select-consumer', [\App\Http\Controllers\Admin\ManualReadingsController::class, 'selectConsumer'])->name('readings.manual.select_consumer');
            Route::get('/readings/create', [\App\Http\Controllers\Admin\ManualReadingsController::class, 'create'])->name('readings.manual.create');
            Route::post('/readings', [\App\Http\Controllers\Admin\ManualReadingsController::class, 'store'])->name('readings.manual.store');
            Route::get('/readings/{reading}/edit', [\App\Http\Controllers\Admin\ManualReadingsController::class, 'edit'])->name('readings.manual.edit');
            Route::patch('/readings/{reading}', [\App\Http\Controllers\Admin\ManualReadingsController::class, 'update'])->name('readings.manual.update');
        });

        // Consumers Module
        Route::resource('consumers', ConsumersController::class)->middleware('can:manage-consumers');
        Route::post('consumers/{consumer}/assign-meter', [ConsumersController::class, 'assignMeter'])->middleware('can:manage-consumers')->name('consumers.assign_meter');
        Route::delete('consumers/{consumer}/meters/{waterMeter}', [ConsumersController::class, 'removeMeter'])->middleware('can:manage-consumers')->name('consumers.remove_meter');
        Route::post('consumers/{consumer}/deactivate', [ConsumersController::class, 'deactivate'])->middleware('can:manage-consumers')->name('consumers.deactivate');
        Route::get('consumers/{consumer}/issue-ids', [ConsumersController::class, 'issueIdsForm'])->middleware('can:manage-consumers')->name('consumers.issue_ids.form');
        Route::post('consumers/{consumer}/issue-ids', [ConsumersController::class, 'issueIdsStore'])->middleware('can:manage-consumers')->name('consumers.issue_ids.store');
        Route::get('consumers/{consumer}/replace-tag', [ConsumersController::class, 'replaceTagForm'])->middleware('can:manage-consumers')->name('consumers.replace_tag.form');
        Route::post('consumers/{consumer}/replace-tag', [ConsumersController::class, 'replaceTagStore'])->middleware('can:manage-consumers')->name('consumers.replace_tag.store');

        // Barangays CRUD (Admin)
        Route::post('/barangays', [BarangaysController::class, 'store'])->name('barangays.store');
        Route::patch('/barangays/{barangay}', [BarangaysController::class, 'update'])->name('barangays.update');
        Route::delete('/barangays/{barangay}', [BarangaysController::class, 'destroy'])->name('barangays.destroy');
    });
}
