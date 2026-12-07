<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    public $timestamps = true;

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'action',
        'table_name',
        'record_id',
        'old_values',
        'new_values',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            'CREATE' => 'Creó un registro',
            'UPDATE' => 'Actualizó un registro',
            'DELETE' => 'Eliminó un registro',
            'LOGIN' => 'Inició sesión',
            'LOGOUT' => 'Cerró sesión',
            default => ucfirst(strtolower($this->action)),
        };
    }

    public function getModuleLabelAttribute(): string
    {
        return match ($this->table_name) {
            'products' => 'Productos',
            'orders' => 'Pedidos',
            'inventories' => 'Inventario',
            'inventory_movements' => 'Movimientos',
            'users' => 'Usuarios',
            'customers' => 'Clientes',
            default => ucfirst(str_replace('_', ' ', $this->table_name)),
        };
    }
}
