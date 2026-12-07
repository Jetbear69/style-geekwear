<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Guarda el momento exacto en que el pedido quedó disponible para recojo en
 * la agencia. Así el timeline no reutiliza la fecha de la última actualización.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->timestamp('ready_for_pickup_at')->nullable()->after('shipped_at');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn('ready_for_pickup_at');
        });
    }
};
