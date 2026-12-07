<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopping_cart_items', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->unsignedBigInteger('shopping_cart_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('size_id')->nullable();
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('shopping_cart_id', 'idx_shopping_cart_items_cart');
            $table->index('product_id', 'idx_shopping_cart_items_product');
            $table->index('size_id', 'idx_shopping_cart_items_size');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopping_cart_items');
    }
};
