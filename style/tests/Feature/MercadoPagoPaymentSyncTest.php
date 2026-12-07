<?php

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Services\MercadoPagoService;
use MercadoPago\Resources\Payment as MercadoPagoPayment;

function mercadoPagoOrder(): array
{
    $customer = Customer::create([
        'first_name' => 'Cliente',
        'last_name' => 'Tarjeta',
        'email' => 'tarjeta@example.com',
        'password' => 'Secret123',
    ]);

    $order = Order::create([
        'customer_id' => $customer->id,
        'order_number' => 'PED-00120',
        'subtotal' => 46.90,
        'shipping_cost' => 0,
        'shipping_type' => 'EXPRESS',
        'total' => 46.90,
        'payment_status' => 'PENDING',
        'status' => 'PREPARING',
        'origin' => 'WEB',
        'type' => 'Venta',
        'payment_method' => 'CARD',
    ]);

    $payment = Payment::create([
        'order_id' => $order->id,
        'transaction_code' => 'PAG-00120',
        'payment_method' => 'CARD',
        'provider' => 'MERCADOPAGO',
        'external_reference' => 'PED-00120',
        'amount' => 46.90,
        'payment_status' => 'PENDING',
    ]);

    return [$order, $payment];
}

function approvedRemotePayment(int $orderId, int $remoteId = 188780261941): MercadoPagoPayment
{
    $remote = new MercadoPagoPayment();
    $remote->id = $remoteId;
    $remote->external_reference = (string) $orderId;
    $remote->status = 'approved';
    $remote->status_detail = 'accredited';
    $remote->transaction_amount = 46.90;
    $remote->currency_id = 'PEN';
    $remote->date_approved = '2026-11-15T17:44:31.000-05:00';
    $remote->payment_method_id = 'visa';
    $remote->payment_type_id = 'credit_card';
    $remote->live_mode = false;
    $remote->installments = 1;

    return $remote;
}

test('sincronizar el mismo pago varias veces registra una sola actividad', function () {
    config(['services.mercadopago.access_token' => 'test-token']);

    [$order, $payment] = mercadoPagoOrder();

    $service = app(MercadoPagoService::class);

    // Webhook + polling + vuelta al sitio pueden sincronizar el mismo pago.
    $service->syncPayment(approvedRemotePayment($order->id));
    $service->syncPayment(approvedRemotePayment($order->id));
    $service->syncPayment(approvedRemotePayment($order->id));

    $logs = AuditLog::where('table_name', 'payments')
        ->where('record_id', $payment->id)
        ->get();

    expect($logs)->toHaveCount(1)
        ->and($logs->first()->new_values['payment_status'])->toBe('APPROVED')
        ->and($logs->first()->new_values['actor_name'])->toBe('Mercado Pago')
        ->and($payment->fresh()->payment_status)->toBe('APPROVED')
        ->and($order->fresh()->payment_status)->toBe('PAID');
});

test('un rechazo posterior a la aprobacion no revierte el pago', function () {
    config(['services.mercadopago.access_token' => 'test-token']);

    [$order, $payment] = mercadoPagoOrder();

    $service = app(MercadoPagoService::class);
    $service->syncPayment(approvedRemotePayment($order->id));

    $rejected = approvedRemotePayment($order->id);
    $rejected->status = 'rejected';
    $rejected->status_detail = 'cc_rejected_other_reason';

    $service->syncPayment($rejected);

    expect($payment->fresh()->payment_status)->toBe('APPROVED')
        ->and($order->fresh()->payment_status)->toBe('PAID')
        ->and(AuditLog::where('table_name', 'payments')->where('record_id', $payment->id)->count())->toBe(1);
});
