<?php

use Illuminate\Database\Migrations\Migration;

/**
 * No-op duplicate of reader_id addition.
 * The canonical migration is 2025_09_17_210700_add_reader_id_to_meter_readings.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No-op to avoid duplicate column/index creation.
    }

    public function down(): void
    {
        // No-op
    }
};
