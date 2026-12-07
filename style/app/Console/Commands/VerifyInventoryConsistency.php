<?php

namespace App\Console\Commands;

use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Comando para verificar consistencia del inventario.
 *
 * Compara inventories.current_stock contra SUM(product_sizes.stock) por producto.
 * Reporta discrepancias SIN corregirlas automáticamente.
 */
class VerifyInventoryConsistency extends Command
{
    protected $signature = 'inventory:verify-consistency';
    protected $description = 'Verifica consistencia entre inventories.current_stock y SUM(product_sizes.stock)';

    public function handle(): int
    {
        $this->info('Iniciando verificación de consistencia de inventario...');

        $inventories = Inventory::with('product')->get();

        $this->output->progressStart($inventories->count());

        $totalChecked = 0;
        $discrepancies = 0;
        $results = [];

        foreach ($inventories as $inventory) {
            $productId = $inventory->product_id;
            $currentStock = (int) $inventory->current_stock;

            // Calcular suma real de product_sizes para este producto
            $sumSizes = DB::table('product_sizes')
                ->where('product_id', $productId)
                ->where('status', 'ACTIVE')
                ->sum('stock');

            $sumSizes = (int) $sumSizes;

            if ($currentStock !== $sumSizes) {
                $difference = $currentStock - $sumSizes;
                $results[] = [
                    'product_id' => $productId,
                    'product_name' => $inventory->product?->name ?? 'N/A',
                    'inventory_stock' => $currentStock,
                    'sum_sizes_stock' => $sumSizes,
                    'difference' => $difference,
                ];
                $discrepancies++;
            }

            $totalChecked++;
            $this->output->progressAdvance();
        }

        $this->output->progressFinish();

        $this->info("Productos verificados: {$totalChecked}");
        $this->info("Discrepancias encontradas: {$discrepancies}");

        if ($discrepancies > 0) {
            $this->warn('DISCREPANCIAS DETECTADAS:');
            $this->table(
                ['Producto ID', 'Producto', 'inventories.current_stock', 'SUM(product_sizes.stock)', 'Diferencia'],
                array_map(fn ($r) => [
                    $r['product_id'],
                    $r['product_name'],
                    $r['inventory_stock'],
                    $r['sum_sizes_stock'],
                    $r['difference'],
                ], $results)
            );

            $this->warn('NOTA: No se realizaron correcciones automáticas. Revise manualmente cada discrepancia.');
        } else {
            $this->info('✓ Todas las existencias son consistentes.');
        }

        return Command::SUCCESS;
    }
}
