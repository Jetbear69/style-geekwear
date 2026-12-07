<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;

function pendingMercadoPagoOrder(): array
{
    $customer = Customer::create([
        'first_name' => 'Cliente',
        'last_name' => 'Pendiente',
        'email' => 'pendiente@example.com',
        'password' => 'Secret123',
    ]);

    $order = Order::create([
        'customer_id' => $customer->id,
        'order_number' => 'PED-00099',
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

    Payment::create([
        'order_id' => $order->id,
        'transaction_code' => 'PAG-00099',
        'payment_method' => 'CARD',
        'provider' => 'MERCADOPAGO',
        'external_reference' => 'PED-00099',
        'amount' => 46.90,
        'payment_status' => 'PENDING',
    ]);

    return [$customer, $order];
}

test('pending Mercado Pago orders expose a retry action to their owner', function () {
    [$customer, $order] = pendingMercadoPagoOrder();

    $this->actingAs($customer, 'customer')
        ->getJson(route('shop.account.orders.detail', $order->id))
        ->assertOk()
        ->assertJson([
            'can_retry' => true,
            'retry_url' => route('cart.mp.retry', $order),
        ]);
});

test('order owners can poll the Mercado Pago payment status', function () {
    [$customer, $order] = pendingMercadoPagoOrder();

    $this->actingAs($customer, 'customer')
        ->getJson(route('cart.mp.status', $order->id))
        ->assertOk()
        ->assertJson([
            'approved' => false,
            'rejected' => false,
            'payment_status' => 'PENDING',
            'result_url' => route('cart.mp.result', $order),
        ]);
});

test('customers cannot poll another customers payment status', function () {
    [, $order] = pendingMercadoPagoOrder();

    $other = Customer::create([
        'first_name' => 'Otro',
        'last_name' => 'Cliente',
        'email' => 'otro@example.com',
        'password' => 'Secret123',
    ]);

    $this->actingAs($other, 'customer')
        ->getJson(route('cart.mp.status', $order->id))
        ->assertNotFound();
});

test('approved Mercado Pago orders do not expose a retry action', function () {
    [$customer, $order] = pendingMercadoPagoOrder();

    $order->payments()->update(['payment_status' => 'APPROVED']);
    $order->update(['payment_status' => 'PAID']);

    $this->actingAs($customer, 'customer')
        ->getJson(route('shop.account.orders.detail', $order->id))
        ->assertOk()
        ->assertJson(['can_retry' => false]);
});
