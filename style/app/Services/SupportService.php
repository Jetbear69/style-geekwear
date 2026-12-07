<?php

namespace App\Services;

class SupportService
{
    public function getSections(): array
    {
        return [
            'start' => 'Empezando',
            'orders' => 'Pedidos',
            'products' => 'Productos',
            'customers' => 'Clientes',
            'reports' => 'Reportes',
            'settings' => 'Configuración',
            'payments' => 'Pagos',
            'shipments' => 'Envíos',
        ];
    }
}