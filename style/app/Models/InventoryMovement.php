<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    use HasFactory;

    /**
     * La tabla solo tiene created_at (sin updated_at).
     *
     * @var bool
     */
    public $timestamps = false;

    protected $fillable = [
        'inventory_id',
        'size_id',
        'user_id',
        'movement_type',
        'motivo',
        'quantity',
        'previous_stock',
        'current_stock',
        'observation',
        'reference_type',
        'reference_id',
    ];

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
