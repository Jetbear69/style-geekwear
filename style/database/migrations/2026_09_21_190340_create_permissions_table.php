<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->string('module', 50);
            $table->enum('status', ['ACTIVE','INACTIVE'])->default('ACTIVE');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->unique('name', 'uk_permissions_name');
            $table->index('module', 'idx_permissions_module');
            $table->index('status', 'idx_permissions_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
