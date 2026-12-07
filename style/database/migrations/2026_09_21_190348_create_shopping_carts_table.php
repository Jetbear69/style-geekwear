<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopping_carts', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->unsignedBigInteger('customer_id');
            $table->enum('status', ['ACTIVE','ABANDONED','COMPLETED'])->default('ACTIVE');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('customer_id', 'idx_shopping_carts_customer');
            $table->index('status', 'idx_shopping_carts_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopping_carts');
    }
};
