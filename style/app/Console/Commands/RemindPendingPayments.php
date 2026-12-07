<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\AdminNotificationService;
use Illuminate\Console\Command;

class RemindPendingPayments extends Command
{
    protected $signature = 'payments:remind-pending';

    protected $description = 'Genera recordatorios para pagos pendientes con más de 20 horas (reserva de 24h)';

    public function handle(): int
    {
        $payments = Payment::with('order')
            ->where('payment_status', 'PENDING')
            ->where('created_at', '<=', now()->subHours(20))
            ->whereHas('order', fn ($q) => $q
                ->where('payment_status', 'PENDING')
                ->where('status', '!=', 'CANCEL'))
            ->get();

        $reminders = 0;

        foreach ($payments as $payment) {
            $deadline = $payment->created_at->copy()->addHours(24);
            $minutesLeft = (int) now()->diffInMinutes($deadline, false);
            $hoursLeft = $minutesLeft > 0 ? (int) ceil($minutesLeft / 60) : 0;

            AdminNotificationService::pendingPaymentReminder($payment, $hoursLeft);
            $reminders++;
        }

        $this->info("Pagos pendientes evaluados: {$reminders}");

        return Command::SUCCESS;
    }
}
