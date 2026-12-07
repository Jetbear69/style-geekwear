<?php

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;

class SyncRefundedPayments extends Command
{
    protected $signature = 'payments:sync-refunded {--dry-run : Solo mostrar los pagos que se actualizarian, sin guardar}';
    protected $description = 'Actualiza pagos a REFUNDED cuando su pedido asociado esta cancelado';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $payments = Payment::whereHas('order', fn ($q) => $q->where('status', 'CANCEL'))
            ->whereIn('payment_status', ['PAID', 'APPROVED'])
            ->get();

        if ($payments->isEmpty()) {
            $this->info('No hay pagos que sincronizar.');
            return self::SUCCESS;
        }

        $this->info("Pagos encontrados: {$payments->count()}");

        foreach ($payments as $payment) {
            $this->line("  {$payment->transaction_code} -> pedido {$payment->order->order_number} ({$payment->payment_status} -> REFUNDED)");
            if (! $dryRun) {
                $payment->update(['payment_status' => 'REFUNDED']);
            }
        }

        if ($dryRun) {
            $this->info('Modo dry-run: no se guardaron cambios. Ejecuta sin --dry-run para aplicar.');
        } else {
            $this->info('Pagos actualizados correctamente.');
        }

        return self::SUCCESS;
    }
}