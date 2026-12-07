<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSize extends Model
{
    /**
     * Tabla pivote con atributos (stock por talla).
     * Clave primaria compuesta (product_id, size_id): sin incremento ni clave única.
     */
    protected $table = 'product_sizes';

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = [
        'product_id',
        'size_id',
        'stock',
        'minimum_stock',
        'status',
    ];

    protected $casts = [
        'stock' => 'integer',
        'minimum_stock' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    /**
     * Scope: variantes con stock en nivel crítico (stock <= mínimo).
     */
    public function scopeCritical($query)
    {
        return $query->whereColumn('stock', '<=', 'minimum_stock');
    }

    /**
     * Scope: solo variantes activas.
     */
    public function scopeActive($query)
    {
        return $query->where('product_sizes.status', 'ACTIVE');
    }
}
