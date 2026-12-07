<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'payment_method',
        'transaction_code',
        'provider',
        'external_reference',
        'preference_id',
        'provider_payment_id',
        'amount',
        'payment_status',
        'status_detail',
        'raw_payload',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'raw_payload' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function nextTransactionCode(): string
    {
        $lastTransactionCode = self::query()
            ->whereNotNull('transaction_code')
            ->where('transaction_code', 'like', 'PAG-%')
            ->latest('id')
            ->value('transaction_code');

        if (! $lastTransactionCode) {
            return 'PAG-00001';
        }

        if (! preg_match('/(\d+)$/', $lastTransactionCode, $matches)) {
            return 'PAG-00001';
        }

        $nextNumber = (int) $matches[1] + 1;

        return 'PAG-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'YAPE' => 'Yape',
            'PLIN' => 'Plin',
            'TRANSFER' => 'Transferencia',
            'CARD' => 'Tarjeta',
            'CASH' => 'Efectivo',
            default => (string) $this->payment_method,
        };
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'PAID', 'APPROVED' => 'Pagado',
            'PENDING' => 'Pendiente',
            'REJECTED' => 'Rechazado',
            'REFUNDED' => 'Reembolsado',
            default => (string) $this->payment_status,
        };
    }

    public function getPaymentStatusColorAttribute(): string
    {
        return match ($this->payment_status) {
            'PAID', 'APPROVED' => 'bg-emerald-50 text-emerald-700',
            'PENDING' => 'bg-amber-50 text-amber-700',
            'REJECTED' => 'bg-red-50 text-red-700',
            'REFUNDED' => 'bg-[#DBEAFE] text-[#1E40AF]',
            default => 'bg-gray-100 text-gray-700',
        };
    }

    public function getOriginLabelAttribute(): string
    {
        return match ($this->order?->origin ?? null) {
            'WEB' => 'Web',
            'STORE' => 'Manual',
            default => $this->order?->origin ?? '—',
        };
    }

    /**
     * URL del logo del método de pago (Yape/Plin) o null si no tiene logo.
     */
    public function getPaymentMethodIconUrlAttribute(): ?string
    {
        return match ($this->payment_method) {
            'YAPE' => asset('images/payments/yape.png'),
            'PLIN' => asset('images/payments/plin.png'),
            default => null,
        };
    }

    /**
     * Nombre del icono Lucide de respaldo cuando no hay logo.
     */
    public function getPaymentMethodFallbackIconAttribute(): string
    {
        return match ($this->payment_method) {
            'TRANSFER' => 'landmark',
            'CARD' => 'credit-card',
            default => 'banknote',
        };
    }
}
