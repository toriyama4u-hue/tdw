<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'consumer';

    public function up(): void
    {
        if (!Schema::connection('consumer')->hasTable('water_meters')) {
            Schema::connection('consumer')->create('water_meters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('consumer_id')
                    ->constrained('consumers')
                    ->cascadeOnDelete();
                $table->string('serial_number')->nullable()->index();
                $table->date('installed_at')->nullable()->index();
                $table->string('status', 32)->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection('consumer')->dropIfExists('water_meters');
    }
};