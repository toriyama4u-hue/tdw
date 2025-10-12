<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class ConsumerMigrationServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Register the consumer-specific migrations path so they are included
     * when running artisan migrate without needing a --path flag.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(database_path('consumer_migrations'));
    }
}