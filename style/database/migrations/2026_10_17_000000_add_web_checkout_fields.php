<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function ($table) {
            $table->decimal('discount', 10, 2)->default(0.00)->after('subtotal');
        });

        // Los pedidos web los crea el cliente (no un usuario del panel),
        // por eso el movimiento de inventario puede quedar sin user_id.
        Schema::table('inventory_movements', function ($table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        // PENDING: pedidos web que esperan comprobante (Yape/Plin/Transferencia).
        // PAID sigue siendo el default: los pedidos del panel administrativo se crean pagados.
        DB::statement("ALTER TABLE orders MODIFY payment_status ENUM('PENDING','PAID','REFUNDED') DEFAULT 'PAID'");
        DB::statement("ALTER TABLE payments MODIFY payment_status ENUM('PENDING','APPROVED','REJECTED','REFUNDED') DEFAULT 'APPROVED'");
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function ($table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });

        DB::statement("ALTER TABLE orders MODIFY payment_status ENUM('PAID','REFUNDED') DEFAULT 'PAID'");
        DB::statement("ALTER TABLE payments MODIFY payment_status ENUM('APPROVED','REJECTED','REFUNDED') DEFAULT 'APPROVED'");

        Schema::table('orders', function ($table) {
            $table->dropColumn('discount');
        });
    }
};
