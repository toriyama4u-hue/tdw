<?php

namespace Tests\Feature;

use Tests\TestCase;

use App\Services\ConsumerServiceInterface;
use App\Services\ConsumerService;
use App\Services\BarangayServiceInterface;
use App\Services\BarangayService;
use App\Services\WaterMeterServiceInterface;
use App\Services\WaterMeterService;

use App\Repositories\ConsumerRepositoryInterface;
use App\Repositories\ConsumerRepository;
use App\Repositories\BarangayRepositoryInterface;
use App\Repositories\BarangayRepository;
use App\Repositories\WaterMeterRepositoryInterface;
use App\Repositories\WaterMeterRepository;

class InterfaceBindingsTest extends TestCase
{
    public function test_service_bindings_resolve_to_implementations(): void
    {
        $this->assertInstanceOf(ConsumerService::class, app(ConsumerServiceInterface::class));
        $this->assertInstanceOf(BarangayService::class, app(BarangayServiceInterface::class));
        $this->assertInstanceOf(WaterMeterService::class, app(WaterMeterServiceInterface::class));
    }

    public function test_repository_bindings_resolve_to_implementations(): void
    {
        $this->assertInstanceOf(ConsumerRepository::class, app(ConsumerRepositoryInterface::class));
        $this->assertInstanceOf(BarangayRepository::class, app(BarangayRepositoryInterface::class));
        $this->assertInstanceOf(WaterMeterRepository::class, app(WaterMeterRepositoryInterface::class));
    }
}