<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('username', 50)->nullable();
            $table->string('email', 150);
            $table->string('password', 255);
            $table->string('remember_token', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('profile_photo', 255)->nullable();
            $table->enum('status', ['ACTIVE','INACTIVE'])->default('ACTIVE');
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->unique('email', 'uk_users_email');
            $table->unique('username', 'uk_users_username');
            $table->index('status', 'idx_users_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
