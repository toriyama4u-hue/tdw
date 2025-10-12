<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'consumer';

    public function up(): void
    {
        if (!Schema::connection('consumer')->hasTable('portal_notifications')) {
            Schema::connection('consumer')->create('portal_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('consumer_id')->index();
                $table->string('title', 255);
                $table->text('message')->nullable();
                $table->timestamp('read_at')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection('consumer')->dropIfExists('portal_notifications');
    }
};