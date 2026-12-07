<?php

use App\Models\Order;

/**
 * El estado mostrado debe priorizar el pago pendiente: un pedido web que
 * todavía no confirma su pago no debe aparecer como "En preparación".
 */
it('muestra pago pendiente mientras el pago no se confirme', function () {
    $order = new Order([
        'status' => 'PREPARING',
        'payment_status' => 'PENDING',
    ]);

    expect($order->status_label)->toBe('Pago pendiente');
    expect($order->status_color)->toContain('334155');
});

it('muestra en preparación cuando el pago ya fue confirmado', function () {
    $order = new Order([
        'status' => 'PREPARING',
        'payment_status' => 'PAID',
    ]);

    expect($order->status_label)->toBe('En preparación');
});

it('no tapa el estado de un pedido cancelado aunque el pago siga pendiente', function () {
    $order = new Order([
        'status' => 'CANCEL',
        'payment_status' => 'PENDING',
    ]);

    expect($order->status_label)->toBe('Cancelado');
});
