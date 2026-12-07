<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\Inventory\NotificationService;
use Illuminate\Console\Command;

/**
 * Comando para revisar alertas de stock de todos los productos.
 *
 * Reutiliza el NotificationService existente para evaluar cada producto
 * y generar/resolver notificaciones de LOW_STOCK y OUT_OF_STOCK.
 */
class CheckStockAlerts extends Command
{
    protected $signature = 'inventory:check-stock-alerts';
    protected $description = 'Revisa stock de todos los productos y genera/resuelve alertas usando NotificationService';

    public function handle(): int
    {
        $this->info('Iniciando revisión de alertas de stock...');

        $products = Product::where('status', 'ACTIVE')
            ->whereHas('inventory')
            ->get(['id', 'name']);

        $this->output->progressStart($products->count());

        $processed = 0;
        $alertsCreated = 0;
        $alertsResolved = 0;

        foreach ($products as $product) {
            // Capturar el estado antes de evaluar
            $beforeLowStock = $this->countActiveNotifications($product->id, 'LOW_STOCK');
            $beforeOutOfStock = $this->countActiveNotifications($product->id, 'OUT_OF_STOCK');

            NotificationService::evaluate($product->id);

            $afterLowStock = $this->countActiveNotifications($product->id, 'LOW_STOCK');
            $afterOutOfStock = $this->countActiveNotifications($product->id, 'OUT_OF_STOCK');

            if ($afterLowStock > $beforeLowStock || $afterOutOfStock > $beforeOutOfStock) {
                $alertsCreated++;
            }
            if ($afterLowStock < $beforeLowStock || $afterOutOfStock < $beforeOutOfStock) {
                $alertsResolved++;
            }

            $processed++;
            $this->output->progressAdvance();
        }

        $this->output->progressFinish();

        $this->info("Procesados: {$processed} productos");
        $this->info("Alertas creadas: {$alertsCreated}");
        $this->info("Alertas resueltas: {$alertsResolved}");

        return Command::SUCCESS;
    }

    /**
     * Cuenta notificaciones activas de un tipo para un producto.
     */
    private function countActiveNotifications(int $productId, string $type): int
    {
        return \App\Models\Notification::where('type', $type)
            ->whereJsonContains('data->product_id', $productId)
            ->whereHas('users', fn ($q) => $q->whereNull('resolved_at'))
            ->count();
    }
}
