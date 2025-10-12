<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'consumer';

    public function up(): void
    {
        if (!Schema::connection('consumer')->hasTable('bills')) {
            Schema::connection('consumer')->create('bills', function (Blueprint $table) {
                $table->id();

                $table->foreignId('consumer_id')
                    ->constrained('consumers')
                    ->cascadeOnDelete();

                $table->foreignId('water_meter_id')
                    ->nullable()
                    ->constrained('water_meters')
                    ->nullOnDelete();

                $table->date('billing_month')->index();

                $table->decimal('amount', 12, 2)->default(0);
                $table->decimal('amount_paid', 12, 2)->default(0);

                // Status used by portal UI: unpaid | partial | paid
                $table->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid')->index();

                $table->date('due_date')->nullable()->index();

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection('consumer')->dropIfExists('bills');
    }
};