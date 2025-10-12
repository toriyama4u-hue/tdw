<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_reading_edit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reading_id');
            $table->decimal('old_value', 10, 3);
            $table->decimal('new_value', 10, 3);
            $table->decimal('old_volume', 10, 3)->nullable();
            $table->decimal('new_volume', 10, 3)->nullable();
            $table->string('reason', 500);
            $table->unsignedBigInteger('edited_by');
            $table->timestamp('edited_at');
            $table->timestamps();
            
            $table->foreign('reading_id')->references('id')->on('meter_readings')->onDelete('cascade');
            $table->foreign('edited_by')->references('id')->on('users')->onDelete('cascade');
            $table->index('reading_id');
            $table->index('edited_by');
            $table->index('edited_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_reading_edit_logs');
    }
};
