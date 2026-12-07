<?php

namespace App\Console\Commands;

use App\Models\Inventory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncInventoryStock extends Command
{
    protected $signature = 'inventory:sync-stock';
    protected $description = 'Sincroniza inventories.current_stock con la suma real de product_sizes.stock por producto';

    public function handle(): int
    {
        $this->info('Sincronizando inventario...');

        $inventories = Inventory::all();

        $updated = 0;

        foreach ($inventories as $inventory) {
            $totals = DB::table('product_sizes')
                ->where('product_id', $inventory->product_id)
                ->selectRaw('COALESCE(SUM(stock), 0) as total_stock, COALESCE(SUM(minimum_stock), 0) as total_min')
                ->first();

            $totalStock = (int) $totals->total_stock;
            $totalMin = (int) $totals->total_min;

            $availability = match (true) {
                $totalStock <= 0 => 'AGOTADO',
                $totalMin > 0 && $totalStock <= $totalMin => 'STOCK BAJO',
                default => 'EN STOCK',
            };

            if ((int) ($inventory->current_stock ?? 0) !== $totalStock || (int) ($inventory->minimum_stock ?? 0) !== $totalMin || $inventory->availability !== $availability) {
                DB::table('inventories')
                    ->where('id', $inventory->id)
                    ->update([
                        'current_stock' => $totalStock,
                        'minimum_stock' => $totalMin,
                        'availability' => $availability,
                        'updated_at' => now(),
                    ]);

                $updated++;
            }
        }

        $this->info("Inventario sincronizado. Registros actualizados: {$updated}");

        return Command::SUCCESS;
    }
}
