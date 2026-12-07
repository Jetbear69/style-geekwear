<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('dni', 8)->nullable();
            $table->string('email', 150);
            $table->string('password', 255);
            $table->string('phone', 20)->nullable();
            $table->string('profile_photo', 255)->nullable();
            $table->enum('status', ['ACTIVE','INACTIVE'])->default('ACTIVE');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->unique('email', 'uk_customers_email');
            $table->unique('dni', 'dni');
            $table->index('status', 'idx_customers_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
