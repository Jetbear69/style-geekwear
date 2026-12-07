<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->string('type', 30);
            $table->string('title', 100);
            $table->string('message', 255);
            $table->json('data')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('type', 'idx_notifications_type');
            $table->index('created_at', 'idx_notifications_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
