<?php

use App\Models\AuditLog;
use App\Services\ActivityLogService;

test('activity log records its creation timestamp', function () {
    ActivityLogService::log('CREATE', 'orders', 999, [
        'order_number' => 'PED-TEST',
        'customer_name' => 'Cliente Prueba',
    ]);

    expect(AuditLog::first()->created_at)->not->toBeNull();
});

test('recent activity returns the newest records first', function () {
    AuditLog::create([
        'action' => 'CREATE',
        'table_name' => 'orders',
        'record_id' => 1,
        'new_values' => [
            'order_number' => 'PED-OLD',
            'customer_name' => 'Cliente Antiguo',
        ],
        'created_at' => now()->subHour(),
    ]);

    AuditLog::create([
        'action' => 'CREATE',
        'table_name' => 'orders',
        'record_id' => 2,
        'new_values' => [
            'order_number' => 'PED-NEW',
            'customer_name' => 'Cliente Nuevo',
        ],
        'created_at' => now(),
    ]);

    $activities = ActivityLogService::recent(2);

    expect($activities[0]['title'])->toBe('Nuevo pedido PED-NEW');
    expect($activities[1]['title'])->toBe('Nuevo pedido PED-OLD');
});
