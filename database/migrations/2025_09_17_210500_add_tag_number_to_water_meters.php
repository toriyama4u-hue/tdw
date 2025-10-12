<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('water_meters', function (Blueprint $table) {
            if (!Schema::hasColumn('water_meters', 'tag_number')) {
                $table->string('tag_number')->nullable()->after('serial_number');
                $table->unique('tag_number', 'water_meters_tag_number_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('water_meters', function (Blueprint $table) {
            if (Schema::hasColumn('water_meters', 'tag_number')) {
                try { $table->dropUnique('water_meters_tag_number_unique'); } catch (\Throwable $e) {}
                $table->dropColumn('tag_number');
            }
        });
    }
};