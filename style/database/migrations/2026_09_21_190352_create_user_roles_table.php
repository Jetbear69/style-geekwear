<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->timestamp('assigned_at')->nullable();

            $table->primary(['user_id', 'role_id']);
            $table->index('user_id', 'idx_user_roles_user');
            $table->index('role_id', 'idx_user_roles_role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_roles');
    }
};
