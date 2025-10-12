<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'consumer';

    public function up(): void
    {
        if (!Schema::connection('consumer')->hasTable('consumers')) {
            Schema::connection('consumer')->create('consumers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->nullable()->index();
                $table->string('phone', 32)->nullable();
                $table->string('address', 500)->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active')->index();
                $table->foreignId('barangay_id')->nullable()->constrained('barangays')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection('consumer')->dropIfExists('consumers');
    }
};