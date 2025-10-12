<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_reader_assignments', function (Blueprint $table) {
            $table->id();
            // reader_id references users table (role = meter_reader)
            $table->foreignId('reader_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('water_meter_id')->constrained('water_meters')->cascadeOnDelete();

            $table->timestamp('start_at')->useCurrent();
            $table->timestamp('end_at')->nullable();

            // Active flag (application-level constraint: only one active per water_meter_id)
            $table->boolean('active')->default(true)->index();

            // Who assigned this (admin/staff user)
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // Useful indexes for lookups
            $table->index(['reader_id', 'active'], 'mra_reader_active_idx');
            $table->index(['water_meter_id', 'start_at'], 'mra_meter_start_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_reader_assignments');
    }
};