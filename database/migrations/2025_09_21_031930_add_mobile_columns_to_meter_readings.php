<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meter_readings', function (Blueprint $table) {
            if (!Schema::hasColumn('meter_readings', 'reading_value')) {
                $table->decimal('reading_value', 10, 3)->nullable()->after('reading_date');
            }
            if (!Schema::hasColumn('meter_readings', 'captured_at')) {
                $table->dateTime('captured_at')->nullable()->after('reading_value')->index();
            }
            if (!Schema::hasColumn('meter_readings', 'latitude')) {
                $table->decimal('latitude', 10, 6)->nullable()->after('captured_at');
            }
            if (!Schema::hasColumn('meter_readings', 'longitude')) {
                $table->decimal('longitude', 10, 6)->nullable()->after('latitude');
            }
            if (!Schema::hasColumn('meter_readings', 'photo_path')) {
                $table->string('photo_path')->nullable()->after('longitude');
            }
        });
    }

    public function down(): void
    {
        Schema::table('meter_readings', function (Blueprint $table) {
            if (Schema::hasColumn('meter_readings', 'photo_path')) {
                $table->dropColumn('photo_path');
            }
            if (Schema::hasColumn('meter_readings', 'longitude')) {
                $table->dropColumn('longitude');
            }
            if (Schema::hasColumn('meter_readings', 'latitude')) {
                $table->dropColumn('latitude');
            }
            if (Schema::hasColumn('meter_readings', 'captured_at')) {
                try { $table->dropIndex(['captured_at']); } catch (\Throwable $e) {}
                $table->dropColumn('captured_at');
            }
            if (Schema::hasColumn('meter_readings', 'reading_value')) {
                $table->dropColumn('reading_value');
            }
        });
    }
};