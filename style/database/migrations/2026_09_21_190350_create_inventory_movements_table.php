<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->unsignedBigInteger('inventory_id');
            $table->unsignedBigInteger('size_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->enum('movement_type', ['PURCHASE','SALE','ADJUSTMENT','RETURN','DAMAGED','MANUFACTURE']);
            $table->string('motivo', 100)->nullable();
            $table->integer('quantity');
            $table->integer('previous_stock');
            $table->integer('current_stock');
            $table->string('observation', 255)->nullable();
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('inventory_id', 'idx_inventory_movements_inventory');
            $table->index('size_id', 'idx_inventory_movements_size');
            $table->index('user_id', 'idx_inventory_movements_user');
            $table->index('movement_type', 'idx_inventory_movements_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
