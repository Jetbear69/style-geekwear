<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->unsignedBigInteger('product_id');
            $table->integer('current_stock')->default(0);
            $table->integer('minimum_stock')->default(5);
            $table->integer('maximum_stock')->nullable();
            $table->enum('availability', ['EN STOCK','STOCK BAJO','AGOTADO'])->default('EN STOCK');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique('product_id', 'uk_inventory_product');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};
