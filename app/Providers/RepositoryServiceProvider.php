<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\ConsumerRepositoryInterface;
use App\Repositories\ConsumerRepository;
use App\Repositories\BarangayRepositoryInterface;
use App\Repositories\BarangayRepository;
use App\Repositories\WaterMeterRepositoryInterface;
use App\Repositories\WaterMeterRepository;
use App\Services\ConsumerServiceInterface;
use App\Services\ConsumerService;
use App\Services\BarangayServiceInterface;
use App\Services\BarangayService;
use App\Services\WaterMeterServiceInterface;
use App\Services\WaterMeterService;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register application repository bindings.
     */
    public function register(): void
    {
        // Bindings for repositories
        $this->app->bind(
            ConsumerRepositoryInterface::class,
            ConsumerRepository::class
        );

        $this->app->bind(
            BarangayRepositoryInterface::class,
            BarangayRepository::class
        );

        $this->app->bind(
            WaterMeterRepositoryInterface::class,
            WaterMeterRepository::class
        );

        // Bindings for services
        $this->app->bind(
            ConsumerServiceInterface::class,
            ConsumerService::class
        );

        $this->app->bind(
            BarangayServiceInterface::class,
            BarangayService::class
        );

        $this->app->bind(
            WaterMeterServiceInterface::class,
            WaterMeterService::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}