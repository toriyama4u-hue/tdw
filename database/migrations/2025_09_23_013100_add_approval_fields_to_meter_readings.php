<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('meter_readings', function (Blueprint $table) {
            // Financials proposed by mobile app and approved by admin
            if (!Schema::hasColumn('meter_readings', 'proposed_amount')) {
                $table->decimal('proposed_amount', 12, 2)->nullable()->after('volume');
            }
            if (!Schema::hasColumn('meter_readings', 'approved_amount')) {
                $table->decimal('approved_amount', 12, 2)->nullable()->after('proposed_amount');
            }

            // Approval workflow metadata
            if (!Schema::hasColumn('meter_readings', 'validated_at')) {
                $table->dateTime('validated_at')->nullable()->after('status')->index();
            }
            if (!Schema::hasColumn('meter_readings', 'validated_by')) {
                $table->foreignId('validated_by')->nullable()->after('validated_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('meter_readings', 'rejection_reason')) {
                $table->string('rejection_reason', 1024)->nullable()->after('approved_amount');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meter_readings', function (Blueprint $table) {
            if (Schema::hasColumn('meter_readings', 'rejection_reason')) {
                $table->dropColumn('rejection_reason');
            }
            if (Schema::hasColumn('meter_readings', 'validated_by')) {
                $table->dropConstrainedForeignId('validated_by');
            }
            if (Schema::hasColumn('meter_readings', 'validated_at')) {
                try { $table->dropIndex(['validated_at']); } catch (\Throwable $e) {}
                $table->dropColumn('validated_at');
            }
            if (Schema::hasColumn('meter_readings', 'approved_amount')) {
                $table->dropColumn('approved_amount');
            }
            if (Schema::hasColumn('meter_readings', 'proposed_amount')) {
                $table->dropColumn('proposed_amount');
            }
        });
    }
};