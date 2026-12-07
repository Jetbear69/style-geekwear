<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Payment;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'address_id',
        'order_number',
        'subtotal',
        'discount',
        'shipping_cost',
        'shipping_type',
        'total',
        'payment_status',
        'status',
        'origin',
        'type',
        'payment_method',
        'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'total' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function nextOrderNumber(): string
    {
        $lastOrderNumber = self::query()
            ->whereNotNull('order_number')
            ->where('order_number', 'like', 'PED-%')
            ->latest('id')
            ->value('order_number');

        if (! $lastOrderNumber) {
            return 'PED-00001';
        }

        if (! preg_match('/(\d+)$/', $lastOrderNumber, $matches)) {
            return 'PED-00001';
        }

        $nextNumber = (int) $matches[1] + 1;

        return 'PED-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shipment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    /**
     * Enlace wa.me para avisar el recojo al cliente. Null si no hay teléfono.
     */
    public function getPickupWhatsappUrlAttribute(): ?string
    {
        return app(\App\Services\WhatsAppService::class)->pickupUrl($this);
    }

    public function getShippingTypeLabelAttribute(): string
    {
        return match (strtoupper((string) $this->shipping_type)) {
            'COURIER' => 'Courier',
            default => 'Express',
        };
    }

    /**
     * Un pedido con pago pendiente todavía no debe presentarse como
     * "En preparación": primero debe confirmarse el pago. Se deriva la
     * etiqueta sin cambiar el estado interno para no romper el flujo.
     */
    public function isAwaitingPayment(): bool
    {
        return $this->isPaymentPending()
            && in_array($this->status, ['PREPARING', 'PROCESSING', 'PACKED'], true);
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->isAwaitingPayment()) {
            return 'Pago pendiente';
        }

        return match ($this->status) {
            'PREPARING', 'PROCESSING' => 'En preparación',
            'PACKED' => 'Empaquetado',
            'SHIPPING', 'SHIPPED' => 'Enviado',
            'READY_FOR_PICKUP' => 'Listo para recojo',
            'DELIVERED' => 'Entregado',
            'CANCEL', 'CANCELLED' => 'Cancelado',
            default => $this->status,
        };
    }

    public function getStatusColorAttribute(): string
    {
        if ($this->isAwaitingPayment()) {
            return 'bg-[#F1F5F9] text-[#334155]';
        }

        return match ($this->status) {
            'PREPARING', 'PROCESSING' => 'bg-[#FEF3C7] text-[#B45309]',
            'PACKED' => 'bg-[#DBEAFE] text-[#1E40AF]',
            'SHIPPING', 'SHIPPED' => 'bg-[#EDE9FE] text-[#5B21B6]',
            'READY_FOR_PICKUP' => 'bg-[#CCFBF1] text-[#0F766E]',
            'DELIVERED' => 'bg-[#D1FAE5] text-[#065F46]',
            'CANCEL', 'CANCELLED' => 'bg-[#FEE2E2] text-[#991B1B]',
            default => 'bg-gray-100 text-gray-700',
        };
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'PAID', 'APPROVED' => 'Pagado',
            'PENDING' => 'Pago pendiente',
            'REFUNDED' => 'Reembolsado',
            default => (string) $this->payment_status,
        };
    }

    public function getPaymentStatusColorAttribute(): string
    {
        return match ($this->payment_status) {
            'PAID', 'APPROVED' => 'bg-emerald-50 text-emerald-700',
            'PENDING' => 'bg-amber-50 text-amber-700',
            'REFUNDED' => 'bg-gray-100 text-gray-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }

    public function isPaymentPending(): bool
    {
        return $this->payment_status === 'PENDING';
    }

    /** Mientras no haya salido del almacén, el cliente puede cancelar. */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['PREPARING', 'PROCESSING', 'PACKED'], true);
    }

    /** El cliente solo puede cancelar pedidos aún no pagados; un pedido pagado requiere devolución manual. */
    public function canBeCancelledByCustomer(): bool
    {
        return $this->canBeCancelled() && $this->payment_status !== 'PAID';
    }
}
