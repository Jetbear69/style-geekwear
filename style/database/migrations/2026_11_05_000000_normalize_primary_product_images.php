<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Un producto debe tener una sola imagen principal. Si por cargas
     * anteriores quedaron varias marcadas como primarias, el JOIN del
     * catálogo duplicaba la fila del producto (mismo SKU, fotos distintas).
     *
     * Se conserva como principal la imagen más antigua y las demás pasan a
     * ser adicionales para no perder el archivo.
     */
    public function up(): void
    {
        $productIds = DB::table('product_images')
            ->select('product_id')
            ->where('is_primary', 1)
            ->groupBy('product_id')
            ->havingRaw('COUNT(*) > 1')
            ->orderBy('product_id')
            ->pluck('product_id');

        foreach ($productIds as $productId) {
            $keepId = DB::table('product_images')
                ->where('product_id', $productId)
                ->where('is_primary', 1)
                ->orderBy('id')
                ->value('id');

            DB::table('product_images')
                ->where('product_id', $productId)
                ->where('is_primary', 1)
                ->where('id', '!=', $keepId)
                ->update([
                    'is_primary' => 0,
                    'sort_order' => 99,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Corrección de datos irreversible: no se vuelve a marcar una imagen
        // como principal automáticamente.
    }
};
