<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('collection_id')->nullable();
            $table->unsignedBigInteger('color_id')->nullable();
            $table->string('sku', 50);
            $table->string('name', 150);
            $table->string('slug', 180);
            $table->string('short_description', 255)->nullable();
            $table->enum('gender', ['WOMAN','MAN','KIDS'])->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('cost', 10, 2);
            $table->boolean('featured')->default(false);
            $table->enum('status', ['ACTIVE','INACTIVE'])->default('ACTIVE');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->unique('sku', 'uk_products_sku');
            $table->unique('slug', 'uk_products_slug');
            $table->index('category_id', 'idx_products_category');
            $table->index('status', 'idx_products_status');
            $table->index('price', 'idx_products_price');
            $table->index('featured', 'idx_products_featured');
            $table->index('name', 'idx_products_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
