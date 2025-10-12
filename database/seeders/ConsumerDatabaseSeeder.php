<?php

namespace Database\Seeders;

use App\ConsumerPortal\Models\Barangay as ConsumerBarangay;
use App\ConsumerPortal\Models\Bill as ConsumerBill;
use App\ConsumerPortal\Models\Consumer as ConsumerConsumer;
use App\ConsumerPortal\Models\MeterReading as ConsumerMeterReading;
use App\ConsumerPortal\Models\Payment as ConsumerPayment;
use App\ConsumerPortal\Models\WaterMeter as ConsumerWaterMeter;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ConsumerDatabaseSeeder extends Seeder
{
    /**
     * Seed the consumer_water database with demo data aligned to a consumer user.
     */
    public function run(): void
    {
        // Demo data seeding removed. This seeder intentionally does nothing
        // to keep the consumer portal free of sample data.
    }
}