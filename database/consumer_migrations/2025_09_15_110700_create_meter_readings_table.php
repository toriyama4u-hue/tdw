<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'consumer';

    public function up(): void
    {
        if (!Schema::connection('consumer')->hasTable('meter_readings')) {
            Schema::connection('consumer')->create('meter_readings', function (Blueprint $table) {
                $table->id();

                $table->foreignId('consumer_id')
                    ->constrained('consumers')
                    ->cascadeOnDelete();

                $table->foreignId('water_meter_id')
                    ->nullable()
                    ->constrained('water_meters')
                    ->nullOnDelete();

                $table->date('reading_date')->index();

                $table->decimal('volume', 12, 3)->default(0);

                // pending | validated | rejected
                $table->enum('status', ['pending', 'validated', 'rejected'])
                    ->default('pending')
                    ->index();

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection('consumer')->dropIfExists('meter_readings');
    }
};