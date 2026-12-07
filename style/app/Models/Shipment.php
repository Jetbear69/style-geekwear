<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'tracking_code',
        'carrier_tracking',
        'courier_name',
        'delivery_person',
        'vehicle',
        'shipped_at',
        'ready_for_pickup_at',
        'delivered_at',
        'estimated_delivery',
        'notes',
        'shipment_status',
    ];

    protected $casts = [
        'shipped_at' => 'datetime',
        'ready_for_pickup_at' => 'datetime',
        'delivered_at' => 'datetime',
        'estimated_delivery' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function nextTrackingCode(): string
    {
        $last = self::query()
            ->whereNotNull('tracking_code')
            ->where('tracking_code', 'like', 'ENV-%')
            ->latest('id')
            ->value('tracking_code');

        if (! $last || ! preg_match('/(\d+)$/', $last, $m)) {
            return 'ENV-00001';
        }

        return 'ENV-'.str_pad(((int) $m[1]) + 1, 5, '0', STR_PAD_LEFT);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->shipment_status) {
            'PREPARING' => 'En preparación',
            'PACKED' => 'Empaquetado',
            'SHIPPING' => 'Enviado',
            'READY_FOR_PICKUP' => 'Listo para recojo',
            'DELIVERED' => 'Entregado',
            'CANCEL' => 'Cancelado',
            default => (string) $this->shipment_status,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->shipment_status) {
            'PREPARING' => 'bg-[#FEF3C7] text-[#B45309]',
            'PACKED' => 'bg-[#DBEAFE] text-[#1E40AF]',
            'SHIPPING' => 'bg-[#EDE9FE] text-[#5B21B6]',
            'READY_FOR_PICKUP' => 'bg-[#CCFBF1] text-[#0F766E]',
            'DELIVERED' => 'bg-[#D1FAE5] text-[#065F46]',
            'CANCEL' => 'bg-[#FEE2E2] text-[#991B1B]',
            default => 'bg-gray-100 text-gray-700',
        };
    }
}
