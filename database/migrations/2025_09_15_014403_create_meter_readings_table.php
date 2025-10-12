<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumer_id')->constrained('consumers')->cascadeOnDelete();
            $table->foreignId('water_meter_id')->constrained('water_meters')->cascadeOnDelete();
            $table->date('reading_date')->index();
            $table->decimal('volume', 10, 3)->default(0);
            $table->enum('status', ['pending', 'validated', 'rejected'])->default('pending')->index();
            $table->timestamps();

            $table->index(['consumer_id', 'water_meter_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meter_readings');
    }
};
