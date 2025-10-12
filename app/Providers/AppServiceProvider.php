<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\MeterReading;
use App\Models\Bill;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Add domain detection configuration
        $this->configureDomainDetection();

        // Only load admin notifications if we're on admin portal
        if (!$this->isConsumerPortal()) {
            $this->configureAdminNotifications();
        }

        // Configure authorization gates
        $this->configureGates();
    }

    /**
     * Configure domain detection for portal routing
     */
    protected function configureDomainDetection(): void
    {
        $request = request();
        $host = $request->getHost();

        // Get domain configurations with port support for local dev
        $adminDomain = config('app.admin_domain', 'localhost:8000');
        $consumerDomain = config('app.consumer_domain', 'consumer.localhost:8000');

        // Extract host parts for comparison
        $adminHost = parse_url($adminDomain, PHP_URL_HOST) ?? $adminDomain;
        $consumerHost = parse_url($consumerDomain, PHP_URL_HOST) ?? $consumerDomain;
        $currentHost = parse_url($host, PHP_URL_HOST) ?? $host;

        // Determine portal type
        $isConsumerPortal = str_contains($currentHost, $consumerHost);

        // Configure application
        config([
            'app.is_consumer_portal' => $isConsumerPortal,
            'app.current_portal' => $isConsumerPortal ? 'consumer' : 'admin',
            'app.portal_domain' => $isConsumerPortal ? $consumerDomain : $adminDomain
        ]);

        // Share with views
        View::share('isConsumerPortal', $isConsumerPortal);
        View::share('isAdminPortal', !$isConsumerPortal);

        // Debug logging
        if (config('app.domain_debug.enabled') && config('app.domain_debug.log_detection')) {
            Log::debug('Domain Detection', [
                'request_host' => $host,
                'current_host' => $currentHost,
                'consumer_domain' => $consumerDomain,
                'admin_domain' => $adminDomain,
                'is_consumer' => $isConsumerPortal,
                'current_portal' => config('app.current_portal'),
                'portal_domain' => config('app.portal_domain')
            ]);
        }
    }

    /**
     * Configure admin portal notifications
     */
    protected function configureAdminNotifications(): void
    {
        // Share notification counts with the admin layout (cached to reduce query load)
        View::composer('layouts.admin', function ($view) {
            $counts = Cache::remember('sidebar.notifs', 30, function () {
                try {
                    // Avoid breaking the layout on fresh setups where tables may not exist yet
                    if (
                        !\Illuminate\Support\Facades\Schema::hasTable('meter_readings') ||
                        !\Illuminate\Support\Facades\Schema::hasTable('bills')
                    ) {
                        return [
                            '__notifPending' => 0,
                            '__notifOverdue' => 0,
                            '__notifUnpaid'  => 0,
                            '__notifTotal'   => 0,
                        ];
                    }

                    $pending = MeterReading::where('status','pending')->count();

                    $overdue = Bill::whereIn('status', ['unpaid','partial'])
                        ->whereNotNull('due_date')
                        ->whereDate('due_date', '<', Carbon::today())
                        ->count();

                    $unpaid = Bill::where('status','unpaid')->count();
                    $total = $pending + $overdue + $unpaid;

                    return [
                        '__notifPending' => $pending,
                        '__notifOverdue' => $overdue,
                        '__notifUnpaid'  => $unpaid,
                        '__notifTotal'   => $total,
                    ];
                } catch (\Throwable $e) {
                    // Defensive default if anything goes wrong
                    return [
                        '__notifPending' => 0,
                        '__notifOverdue' => 0,
                        '__notifUnpaid'  => 0,
                        '__notifTotal'   => 0,
                    ];
                }
            });

            // Compute CRUD banner (from session) and share to the layout to avoid inline @php in Blade
            $bannerText  = null;
            $bannerClass = 'alert-info';
            foreach ([
                'error'   => 'alert-error',
                'warning' => 'alert-warning',
                'success' => 'alert-success',
                'status'  => 'alert-success',
                'info'    => 'alert-info',
            ] as $key => $cls) {
                if (session()->has($key)) {
                    $bannerText  = session($key);
                    $bannerClass = $cls;
                    break;
                }
            }

            $view->with($counts)
                 ->with(compact('bannerText', 'bannerClass'));
        });
    }

    /**
     * Configure authorization gates
     */
    protected function configureGates(): void
    {
        // Authorization gates
        Gate::define('manage-meter-readers', fn($user) =>
            in_array($user?->role ?? null, ['admin', 'staff'], true)
        );

        Gate::define('manage-users', fn($user) =>
            in_array($user?->role ?? null, ['admin', 'staff'], true)
        );

        Gate::define('manage-consumers', fn($user) =>
            in_array($user?->role ?? null, ['admin', 'staff'], true)
        );
    }

    /**
     * Check if current request is for consumer portal
     */
    public static function isConsumerPortal(): bool
    {
        return (bool) config('app.is_consumer_portal', false);
    }

    /**
     * Check if current request is for admin portal
     */
    public static function isAdminPortal(): bool
    {
        return !static::isConsumerPortal();
    }
}
