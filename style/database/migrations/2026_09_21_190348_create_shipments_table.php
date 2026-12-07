<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->unsignedBigInteger('order_id');
            $table->string('tracking_code', 100);
            $table->string('carrier_tracking', 100)->nullable();
            $table->string('delivery_person', 120)->nullable();
            $table->string('vehicle', 50)->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->date('estimated_delivery')->nullable();
            $table->text('notes')->nullable();
            $table->enum('shipment_status', ['PREPARING','PACKED','SHIPPING','DELIVERED','CANCEL'])->default('PREPARING');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique('tracking_code', 'uk_tracking');
            $table->unique('order_id', 'uk_shipment_order');
            $table->index('shipment_status', 'idx_shipment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
