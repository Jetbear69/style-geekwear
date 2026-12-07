<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->unsignedBigInteger('product_id');
            $table->string('image_path', 255);
            $table->integer('sort_order')->default(1);
            $table->boolean('is_primary')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('product_id', 'idx_product_images_product');
            $table->index('is_primary', 'idx_product_images_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
