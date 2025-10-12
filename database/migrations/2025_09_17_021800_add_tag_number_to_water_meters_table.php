<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * This migration is intentionally a no-op to avoid duplicate "tag_number" handling.
 * See 2025_09_17_210500_add_tag_number_to_water_meters.php for the actual implementation.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No-op: superseded by 2025_09_17_210500_add_tag_number_to_water_meters.php
    }

    public function down(): void
    {
        // No-op
    }
};