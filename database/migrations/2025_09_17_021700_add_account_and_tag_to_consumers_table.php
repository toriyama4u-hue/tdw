<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumers', function (Blueprint $table) {
            if (!Schema::hasColumn('consumers', 'account_number')) {
                $table->string('account_number')->nullable()->unique()->after('email');
            }
            if (!Schema::hasColumn('consumers', 'current_tag_number')) {
                $table->string('current_tag_number')->nullable()->after('account_number');
                $table->index('current_tag_number', 'consumers_current_tag_number_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('consumers', function (Blueprint $table) {
            if (Schema::hasColumn('consumers', 'account_number')) {
                $table->dropUnique(['account_number']);
                $table->dropColumn('account_number');
            }
            if (Schema::hasColumn('consumers', 'current_tag_number')) {
                $table->dropIndex('consumers_current_tag_number_index');
                $table->dropColumn('current_tag_number');
            }
        });
    }
};