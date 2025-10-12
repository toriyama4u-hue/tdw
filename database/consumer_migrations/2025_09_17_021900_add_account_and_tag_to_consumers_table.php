<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('consumer')->table('consumers', function (Blueprint $table) {
            if (!Schema::connection('consumer')->hasColumn('consumers', 'account_number')) {
                $table->string('account_number')->nullable()->after('email');
            }
            if (!Schema::connection('consumer')->hasColumn('consumers', 'current_tag_number')) {
                $table->string('current_tag_number')->nullable()->after('account_number');
                $table->index('current_tag_number', 'consumer_consumers_current_tag_number_idx');
            }
            // Note: uniqueness across consumer DB is optional here; admin DB enforces uniqueness.
        });
    }

    public function down(): void
    {
        Schema::connection('consumer')->table('consumers', function (Blueprint $table) {
            if (Schema::connection('consumer')->hasColumn('consumers', 'account_number')) {
                $table->dropColumn('account_number');
            }
            if (Schema::connection('consumer')->hasColumn('consumers', 'current_tag_number')) {
                $table->dropIndex('consumer_consumers_current_tag_number_idx');
                $table->dropColumn('current_tag_number');
            }
        });
    }
};