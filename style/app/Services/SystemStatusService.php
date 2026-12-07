<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

class SystemStatusService
{
    /**
     * Verifica la consistencia del inventario
     *
     * @return array
     */
    public function verifyInventoryConsistency(): array
    {
        try {
            // Verificar consistencia de stock en tabla pivote product_sizes
            $inconsistentSizes = DB::table('product_sizes')
                ->whereColumn('stock', '<', 'minimum_stock')
                ->where('status', 'ACTIVE')
                ->count();

            // Verificar productos sin variantes
            $productsWithoutVariants = Product::whereDoesntHave('sizes')
                ->where('status', 'ACTIVE')
                ->count();

            // Verificar stock negativo
            $negativeStock = DB::table('product_sizes')->where('stock', '<', 0)->count();

            $isConsistent = ($inconsistentSizes === 0) &&
                           ($productsWithoutVariants === 0) &&
                           ($negativeStock === 0);

            return [
                'consistent' => $isConsistent,
                'issues' => [
                    'inconsistent_sizes' => $inconsistentSizes,
                    'products_without_variants' => $productsWithoutVariants,
                    'negative_stock' => $negativeStock,
                ],
                'timestamp' => now()->toIso8601String(),
            ];
        } catch (\Exception $e) {
            return [
                'consistent' => false,
                'error' => $e->getMessage(),
                'timestamp' => now()->toIso8601String(),
            ];
        }
    }

    /**
     * Obtiene el estado actual del sistema
     *
     * @return array
     */
    public function getCurrentStatus(): array
    {
        return $this->verifyInventoryConsistency();
    }
}
