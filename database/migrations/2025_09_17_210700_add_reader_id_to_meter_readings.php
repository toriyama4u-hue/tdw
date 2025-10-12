<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meter_readings', function (Blueprint $table) {
            if (!Schema::hasColumn('meter_readings', 'reader_id')) {
                // Attribute a reading to the meter reader (user) who submitted it
                $table->foreignId('reader_id')
                    ->nullable()
                    ->after('water_meter_id')
                    ->constrained('users')
                    ->nullOnDelete();
                $table->index('reader_id', 'meter_readings_reader_id_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('meter_readings', function (Blueprint $table) {
            if (Schema::hasColumn('meter_readings', 'reader_id')) {
                try { $table->dropIndex('meter_readings_reader_id_index'); } catch (\Throwable $e) {}
                // Drop the FK+column safely
                try { $table->dropConstrainedForeignId('reader_id'); } catch (\Throwable $e) { $table->dropColumn('reader_id'); }
            }
        });
    }
};