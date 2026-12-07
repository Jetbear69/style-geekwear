<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FixMovementsStock extends Command
{
    protected $signature = 'fix:movements-stock';
    protected $description = 'Fix previous_stock and current_stock in inventory_movements to be per-size instead of cumulative';

    public function handle()
    {
        $movements = DB::table('inventory_movements')
            ->orderBy('inventory_id')
            ->orderBy('size_id')
            ->orderBy('created_at')
            ->get();

        // Group by inventory_id + size_id to calculate per-size stock
        $sizeStock = []; // key: "inventoryId_sizeId" => running stock for that size
        $fixed = 0;

        foreach ($movements as $m) {
            $key = $m->inventory_id . '_' . $m->size_id;
            $prevStock = $sizeStock[$key] ?? 0;
            $newStock = $prevStock + $m->quantity;

            if ($m->previous_stock !== $prevStock || $m->current_stock !== $newStock) {
                DB::table('inventory_movements')
                    ->where('id', $m->id)
                    ->update([
                        'previous_stock' => $prevStock,
                        'current_stock' => $newStock,
                    ]);
                $fixed++;
            }

            $sizeStock[$key] = $newStock;
        }

        $this->info("Fixed {$fixed} movement records with per-size stock tracking.");
        return Command::SUCCESS;
    }
}
