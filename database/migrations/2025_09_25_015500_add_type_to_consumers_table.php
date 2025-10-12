<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumers', function (Blueprint $table) {
            if (!Schema::hasColumn('consumers', 'type')) {
                // Use string for broad DB compatibility; enforce values at app level.
                $table->string('type', 16)->default('residential')->after('status')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('consumers', function (Blueprint $table) {
            if (Schema::hasColumn('consumers', 'type')) {
                $table->dropIndex(['type']);
                $table->dropColumn('type');
            }
        });
    }
};