<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'consumer';

    public function up(): void
    {
        // Add zone_id only if it does not already exist
        if (!Schema::connection('consumer')->hasColumn('consumers', 'zone_id')) {
            Schema::connection('consumer')->table('consumers', function (Blueprint $table) {
                $table->foreignId('zone_id')
                    ->nullable()
                    ->after('barangay_id')
                    ->constrained('zones')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection('consumer')->hasColumn('consumers', 'zone_id')) {
            Schema::connection('consumer')->table('consumers', function (Blueprint $table) {
                // Drop FK first if it exists, then the column
                try {
                    $table->dropForeign(['zone_id']);
                } catch (\Throwable $e) {
                    // ignore if FK name differs or doesn't exist
                }
                $table->dropColumn('zone_id');
            });
        }
    }
};