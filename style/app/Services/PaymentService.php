<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * Normalize payment status from various input formats.
     */
    public function normalizeStatus(?string $value): ?string
    {
        return match (strtoupper((string) $value)) {
            'PAGADO', 'APPROVED', 'PAID' => 'APPROVED',
            'PENDIENTE', 'PENDING' => 'PENDING',
            'RECHAZADO', 'REJECTED' => 'REJECTED',
            'REEMBOLSADO', 'REFUNDED' => 'REFUNDED',
            default => null,
        };
    }

    /**
     * Confirmar manualmente el pago de un pedido web (Yape/Plin/Transferencia).
     *
     * Marca el pago como APPROVED con fecha de pago y el pedido como PAID,
     * habilitando así su empaquetado y envío.
     *
     * @throws \Exception Si el pago no existe o está cancelado/reembolsado.
     */
    public function confirm(int $paymentId): Payment
    {
        $payment = DB::transaction(function () use ($paymentId) {
            $payment = Payment::with('order')->lockForUpdate()->find($paymentId);

            if (! $payment) {
                throw new \Exception('Pago no encontrado.');
            }

            if (in_array($payment->payment_status, ['PAID', 'APPROVED'], true)) {
                return $payment;
            }

            if ($payment->payment_status === 'REFUNDED') {
                throw new \Exception('El pago fue reembolsado y no se puede confirmar.');
            }

            if ($payment->provider === MercadoPagoService::PROVIDER) {
                throw new \Exception('Los pagos con Mercado Pago se confirman automáticamente. Si no se actualizan, revisa la configuración del webhook.');
            }

            $payment->update([
                'payment_status' => 'APPROVED',
                'paid_at' => now(),
            ]);

            $order = $payment->order;
            if ($order) {
                $order->update(['payment_status' => 'PAID']);
            }

            ActivityLogService::log('UPDATE', 'payments', $payment->id, [
                'transaction_code' => $payment->transaction_code,
                'order_number' => $order?->order_number,
                'payment_status' => 'APPROVED',
            ]);

            return $payment->fresh();
        });

        AdminNotificationService::resolvePaymentNotifications($payment->id);

        return $payment;
    }

    /**
     * Normalize payment method from various input formats.
     */
    public function normalizeMethod(?string $value): ?string
    {
        return match (strtoupper((string) $value)) {
            'YAPE' => 'YAPE',
            'PLIN' => 'PLIN',
            'TRANSFERENCIA', 'TRANSFER' => 'TRANSFER',
            'TARJETA', 'CARD' => 'CARD',
            'EFECTIVO', 'CASH' => 'CASH',
            default => null,
        };
    }

    /**
     * Build the base query for payment listing with optional filters.
     */
    public function buildQuery(array $filters = []): Builder
    {
        return Payment::with('order.customer')
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('transaction_code', 'like', "%{$s}%")
                    ->orWhere('payment_method', 'like', "%{$s}%")
                    ->orWhereHas('order.customer', fn ($cq) => $cq
                        ->where('first_name', 'like', "%{$s}%")
                        ->orWhere('last_name', 'like', "%{$s}%")
                        ->orWhere('dni', 'like', "%{$s}%")
                        ->orWhere('phone', 'like', "%{$s}%")
                    );
            }))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('payment_status', $this->normalizeStatus($s)))
            ->when($filters['payment_method'] ?? null, fn ($q, $m) => $q->where('payment_method', $this->normalizeMethod($m)))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * Extract filter values from a Request-like object into an array.
     */
    public function extractFilters($request): array
    {
        return [
            'search' => $request->filled('search') ? trim($request->search) : null,
            'status' => $request->filled('status') && $request->status !== 'Todos' ? $request->status : null,
            'payment_method' => $request->filled('payment_method') && $request->payment_method !== 'Todos' ? $request->payment_method : null,
        ];
    }

    /**
     * Check if any filters are active.
     */
    public function hasActiveFilters(array $filters): bool
    {
        return collect($filters)->filter()->isNotEmpty();
    }
}
