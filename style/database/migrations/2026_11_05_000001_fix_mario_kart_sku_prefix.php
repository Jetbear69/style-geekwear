<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * El producto "Polo Mario Kart Racing" se creó cuando su categoría se
     * llamaba "Gaming" (prefijo GA). Luego la categoría se renombró a
     * "Videojuegos", pero el SKU ya no debe regenerarse. Se corrige una sola
     * vez para que el prefijo coincida con su categoría actual.
     */
    public function up(): void
    {
        $product = DB::table('products')
            ->where('sku', 'ST-GA-00001')
            ->where('slug', 'polo-mario-kart-racing')
            ->first();

        if (! $product) {
            return;
        }

        $alreadyExists = DB::table('products')
            ->where('sku', 'ST-VI-00001')
            ->where('id', '!=', $product->id)
            ->exists();

        if ($alreadyExists) {
            return;
        }

        DB::table('products')
            ->where('id', $product->id)
            ->update([
                'sku' => 'ST-VI-00001',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('products')
            ->where('sku', 'ST-VI-00001')
            ->where('slug', 'polo-mario-kart-racing')
            ->update([
                'sku' => 'ST-GA-00001',
                'updated_at' => now(),
            ]);
    }
};
