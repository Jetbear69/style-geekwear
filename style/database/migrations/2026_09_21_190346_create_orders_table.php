<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('address_id')->nullable();
            $table->string('order_number', 30);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('shipping_cost', 10, 2)->default(0.00);
            $table->enum('shipping_type', ['COURIER','EXPRESS'])->default('EXPRESS');
            $table->decimal('total', 10, 2);
            $table->enum('payment_status', ['PAID','REFUNDED'])->default('PAID');
            $table->enum('status', ['PREPARING','PACKED','SHIPPING','DELIVERED','CANCEL'])->default('PREPARING');
            $table->enum('origin', ['STORE','WEB'])->default('STORE');
            $table->enum('type', ['Venta','Servicio'])->default('Venta');
            $table->string('payment_method', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique('order_number', 'uk_orders_number');
            $table->index('customer_id', 'idx_orders_customer');
            $table->index('address_id', 'fk_orders_address');
            $table->index('payment_status', 'idx_orders_payment_status');
            $table->index('status', 'idx_orders_status');
            $table->index('origin', 'idx_orders_origin');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
