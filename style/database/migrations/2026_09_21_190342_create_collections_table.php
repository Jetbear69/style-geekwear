<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collections', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->string('name', 100);
            $table->string('slug', 120);
            $table->string('description', 255)->nullable();
            $table->string('image', 255)->nullable();
            $table->enum('status', ['ACTIVE','INACTIVE'])->default('ACTIVE');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->unique('name', 'uk_collections_name');
            $table->unique('slug', 'uk_collections_slug');
            $table->index('status', 'idx_collections_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collections');
    }
};
