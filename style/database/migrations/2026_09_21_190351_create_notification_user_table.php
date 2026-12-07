<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_user', function (Blueprint $table) {
            $table->unsignedBigInteger('notification_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->primary(['notification_id', 'user_id']);
            $table->index('read_at', 'idx_notification_user_read');
            $table->index('created_at', 'idx_notification_user_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_user');
    }
};
