<?php

namespace App\Http\Controllers\Admin;

use App\Models\Inventory;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SystemStatusController extends Controller
{
    /**
     * Obtener el estado actual del sistema
     */
    public function status(): JsonResponse
    {
        try {
            $inventoryStatus = $this->getInventoryStatus();

            return response()->json([
                'status' => 'operational',
                'inventory' => $inventoryStatus,
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'connection_error',
                'error' => 'Error al verificar estado',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function verify(): JsonResponse
    {
        try {
            $inventoryStatus = $this->getInventoryStatus();

            return response()->json([
                'status' => 'operational',
                'inventory' => $inventoryStatus,
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'verification_error',
                'error' => 'Error de verificación',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    private function getInventoryStatus(): array
    {
        $products = \App\Models\Product::count();
        $stockAlert = \App\Models\Inventory::where('availability', '!=', 'EN STOCK')->count();
        $movements = \App\Models\InventoryMovement::count();

        return [
            'products' => $products,
            'stock_alert' => $stockAlert,
            'movements' => $movements,
        ];
    }
}
