<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (!Schema::hasColumn('bills', 'previous_reading')) {
                $table->decimal('previous_reading', 12, 3)->nullable()->after('water_meter_id');
            }
            if (!Schema::hasColumn('bills', 'present_reading')) {
                $table->decimal('present_reading', 12, 3)->nullable()->after('previous_reading');
            }
            if (!Schema::hasColumn('bills', 'usage_m3')) {
                $table->decimal('usage_m3', 12, 3)->nullable()->after('present_reading');
            }
            if (!Schema::hasColumn('bills', 'franchise_tax')) {
                $table->decimal('franchise_tax', 12, 2)->default(0)->after('amount_paid');
            }
            if (!Schema::hasColumn('bills', 'arrears')) {
                $table->decimal('arrears', 12, 2)->default(0)->after('franchise_tax');
            }
            if (!Schema::hasColumn('bills', 'others')) {
                $table->decimal('others', 12, 2)->default(0)->after('arrears');
            }
            if (!Schema::hasColumn('bills', 'total_due')) {
                $table->decimal('total_due', 12, 2)->nullable()->after('others')->index();
            }
            if (!Schema::hasColumn('bills', 'amount_after_due_date')) {
                $table->decimal('amount_after_due_date', 12, 2)->nullable()->after('total_due');
            }
            if (!Schema::hasColumn('bills', 'meter_reader_date')) {
                $table->date('meter_reader_date')->nullable()->after('due_date')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (Schema::hasColumn('bills', 'meter_reader_date')) {
                // drop index then column (Laravel default index name)
                $table->dropIndex('bills_meter_reader_date_index');
                $table->dropColumn('meter_reader_date');
            }
            if (Schema::hasColumn('bills', 'amount_after_due_date')) {
                $table->dropColumn('amount_after_due_date');
            }
            if (Schema::hasColumn('bills', 'total_due')) {
                $table->dropIndex('bills_total_due_index');
                $table->dropColumn('total_due');
            }
            if (Schema::hasColumn('bills', 'others')) {
                $table->dropColumn('others');
            }
            if (Schema::hasColumn('bills', 'arrears')) {
                $table->dropColumn('arrears');
            }
            if (Schema::hasColumn('bills', 'franchise_tax')) {
                $table->dropColumn('franchise_tax');
            }
            if (Schema::hasColumn('bills', 'usage_m3')) {
                $table->dropColumn('usage_m3');
            }
            if (Schema::hasColumn('bills', 'present_reading')) {
                $table->dropColumn('present_reading');
            }
            if (Schema::hasColumn('bills', 'previous_reading')) {
                $table->dropColumn('previous_reading');
            }
        });
    }
};