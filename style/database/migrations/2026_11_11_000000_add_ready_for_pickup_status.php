<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Agrega el estado READY_FOR_PICKUP ("Listo para recojo") a los enums de
 * pedidos y envíos. Solo lo usan los pedidos COURIER; los EXPRESS mantienen
 * su flujo sin ese estado.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('PREPARING','PACKED','SHIPPING','READY_FOR_PICKUP','DELIVERED','CANCEL') NOT NULL DEFAULT 'PREPARING'");

        DB::statement("ALTER TABLE shipments MODIFY COLUMN shipment_status ENUM('PREPARING','PACKED','SHIPPING','READY_FOR_PICKUP','DELIVERED','CANCEL') NOT NULL DEFAULT 'PREPARING'");
    }

    public function down(): void
    {
        // Antes de revertir el enum hay que devolver esos registros a SHIPPING.
        DB::table('orders')->where('status', 'READY_FOR_PICKUP')->update(['status' => 'SHIPPING']);
        DB::table('shipments')->where('shipment_status', 'READY_FOR_PICKUP')->update(['shipment_status' => 'SHIPPING']);

        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('PREPARING','PACKED','SHIPPING','DELIVERED','CANCEL') NOT NULL DEFAULT 'PREPARING'");

        DB::statement("ALTER TABLE shipments MODIFY COLUMN shipment_status ENUM('PREPARING','PACKED','SHIPPING','DELIVERED','CANCEL') NOT NULL DEFAULT 'PREPARING'");
    }
};
