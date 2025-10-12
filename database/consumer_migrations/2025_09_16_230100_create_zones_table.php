<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'consumer';

    public function up(): void
    {
        if (!Schema::connection('consumer')->hasTable('zones')) {
            Schema::connection('consumer')->create('zones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('barangay_id')->constrained('barangays')->cascadeOnDelete();
                $table->string('name');
                $table->text('description')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active')->index();
                $table->timestamps();

                $table->unique(['barangay_id', 'name']);
            });
        }
    }

    public function down(): void
    {
        Schema::connection('consumer')->dropIfExists('zones');
    }
};