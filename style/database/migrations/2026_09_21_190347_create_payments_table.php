<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->unsignedBigInteger('order_id');
            $table->string('transaction_code', 20);
            $table->enum('payment_method', ['YAPE','PLIN','TRANSFER','CARD','CASH']);
            $table->decimal('amount', 10, 2);
            $table->enum('payment_status', ['APPROVED','REJECTED','REFUNDED'])->default('APPROVED');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique('transaction_code', 'transaction_code');
            $table->index('order_id', 'idx_payments_order');
            $table->index('payment_status', 'idx_payments_status');
            $table->index('payment_method', 'idx_payments_method');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
