<?php

use App\Models\Address;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\ShipmentService;
use App\Services\WhatsAppService;

/**
 * Crea un pedido con su dirección y envío en el estado indicado.
 */
function pickupTestOrder(string $shippingType = 'COURIER', string $status = 'SHIPPING'): array
{
    static $sequence = 0;
    $sequence++;

    $customer = Customer::create([
        'first_name' => 'Cliente',
        'last_name' => 'Prueba',
        'email' => "pickup{$sequence}@example.com",
        'password' => 'Secret123',
        'phone' => '987654321',
    ]);

    $address = Address::create([
        'customer_id' => $customer->id,
        'alias' => 'Casa',
        'recipient_name' => 'Cliente Prueba',
        'phone' => '987654321',
        'district' => 'Cercado',
        'address_line' => 'Agencia Shalom Cercado',
    ]);

    $order = Order::create([
        'customer_id' => $customer->id,
        'address_id' => $address->id,
        'order_number' => 'PED-'.str_pad((string) (90000 + $sequence), 5, '0', STR_PAD_LEFT),
        'subtotal' => 100,
        'shipping_cost' => 10,
        'shipping_type' => $shippingType,
        'total' => 110,
        'payment_status' => 'PAID',
        'status' => $status,
        'origin' => 'WEB',
        'type' => 'Venta',
        'payment_method' => 'CARD',
    ]);

    $shipment = Shipment::create([
        'order_id' => $order->id,
        'tracking_code' => 'ENV-'.str_pad((string) (90000 + $sequence), 5, '0', STR_PAD_LEFT),
        'carrier_tracking' => 'SHALOM-'.$sequence,
        'courier_name' => 'Shalom',
        'shipment_status' => $status,
        'shipped_at' => now(),
    ]);

    return [$order->fresh(), $shipment->fresh()];
}

test('a courier shipment can be marked ready for pickup and returns the whatsapp link', function () {
    $admin = adminUser();
    [$order] = pickupTestOrder('COURIER', 'SHIPPING');

    $response = $this->actingAs($admin)
        ->postJson(route('admin.orders.ready-for-pickup', $order->id))
        ->assertOk()
        ->assertJsonPath('success', true);

    $order->refresh();
    $shipment = Shipment::where('order_id', $order->id)->first();

    expect($order->status)->toBe('READY_FOR_PICKUP');
    expect($order->status_label)->toBe('Listo para recojo');
    expect($shipment->shipment_status)->toBe('READY_FOR_PICKUP');
    expect($shipment->status_label)->toBe('Listo para recojo');

    $url = $response->json('whatsapp_url');
    expect($url)->not->toBeNull();
    expect($url)->toStartWith('https://wa.me/51987654321?text=');

    $message = rawurldecode(substr($url, strlen('https://wa.me/51987654321?text=')));
    expect($message)->toContain('Hola Cliente, tu pedido '.$order->order_number.' ya está disponible para recojo');
    expect($message)->toContain('en la agencia Shalom (Agencia Shalom Cercado).');
    expect($message)->toContain('Puedes recogerlo presentando tu DNI.');
    expect($message)->toContain('Gracias por tu compra en Style Geek Wear.');

    // El pedido ya fue cobrado: el aviso no debe incluir el total.
    expect($message)->not->toContain('S/');
    expect($message)->not->toContain('110');
});

test('the pickup whatsapp message omits the total and uses the customer phone', function () {
    [$order] = pickupTestOrder('COURIER', 'SHIPPING');

    $service = app(WhatsAppService::class);
    $message = $service->pickupMessage($order);

    expect($message)->not->toContain('S/');
    expect($message)->not->toContain('110');
    expect($order->pickup_whatsapp_url)->toContain('https://wa.me/51987654321');
});

test('an express shipment cannot be marked ready for pickup', function () {
    $admin = adminUser();
    [$order] = pickupTestOrder('EXPRESS', 'SHIPPING');

    $this->actingAs($admin)
        ->postJson(route('admin.orders.ready-for-pickup', $order->id))
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect($order->fresh()->status)->toBe('SHIPPING');
    expect(Shipment::where('order_id', $order->id)->first()->shipment_status)->toBe('SHIPPING');
});

test('only a shipping courier order can be marked ready for pickup', function () {
    $admin = adminUser();
    [$order] = pickupTestOrder('COURIER', 'PACKED');

    $this->actingAs($admin)
        ->postJson(route('admin.orders.ready-for-pickup', $order->id))
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect($order->fresh()->status)->toBe('PACKED');
});

test('a pickup order can be confirmed as delivered', function () {
    [$order] = pickupTestOrder('COURIER', 'SHIPPING');

    $shipment = app(ShipmentService::class)->markReadyForPickup($order->id);
    expect($shipment->shipment_status)->toBe('READY_FOR_PICKUP');

    expect($shipment->ready_for_pickup_at)->not->toBeNull();

    $delivered = app(ShipmentService::class)->updateStatus($shipment->id, 'DELIVERED');

    expect($delivered->shipment_status)->toBe('DELIVERED');
    expect($delivered->delivered_at)->not->toBeNull();
    expect($delivered->ready_for_pickup_at)->not->toBeNull();
    expect($order->fresh()->status)->toBe('DELIVERED');
});

test('a courier shipment cannot be delivered before ready for pickup', function () {
    [$order, $shipment] = pickupTestOrder('COURIER', 'SHIPPING');

    expect(fn () => app(ShipmentService::class)->updateStatus($shipment->id, 'DELIVERED'))
        ->toThrow(\Exception::class, 'Primero marca Listo para recojo.');

    expect($shipment->fresh()->shipment_status)->toBe('SHIPPING');
    expect($order->fresh()->status)->toBe('SHIPPING');
});

test('an express shipment can still be delivered directly from shipping', function () {
    [$order, $shipment] = pickupTestOrder('EXPRESS', 'SHIPPING');

    $delivered = app(ShipmentService::class)->updateStatus($shipment->id, 'DELIVERED');

    expect($delivered->shipment_status)->toBe('DELIVERED');
    expect($delivered->delivered_at)->not->toBeNull();
    expect($order->fresh()->status)->toBe('DELIVERED');
});

test('the admin endpoint rejects delivering a courier shipment before ready for pickup', function () {
    $admin = adminUser();
    [$order, $shipment] = pickupTestOrder('COURIER', 'SHIPPING');

    $this->actingAs($admin)
        ->patchJson(route('admin.shipments.status', $shipment->id), ['status' => 'DELIVERED'])
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Primero marca Listo para recojo.');

    expect($shipment->fresh()->shipment_status)->toBe('SHIPPING');
    expect($order->fresh()->status)->toBe('SHIPPING');
});

test('the admin orders page renders the shipment modal without missing blade components', function () {
    $admin = adminUser();
    pickupTestOrder('COURIER', 'SHIPPING');

    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertOk()
        ->assertSee('Seguimiento del envío')
        ->assertSee('Listo para recojo');
});

test('the shipment detail endpoint reports the shipping type for each order', function () {
    $admin = adminUser();
    [$courier] = pickupTestOrder('COURIER', 'SHIPPING');
    [$express] = pickupTestOrder('EXPRESS', 'SHIPPING');

    $this->actingAs($admin)
        ->getJson(route('admin.shipments.by-order', $courier->id))
        ->assertOk()
        ->assertJsonPath('order.shipping_type', 'COURIER');

    $this->actingAs($admin)
        ->getJson(route('admin.shipments.by-order', $express->id))
        ->assertOk()
        ->assertJsonPath('order.shipping_type', 'EXPRESS');
});

test('express customer timelines do not include the pickup step', function () {
    [$order, $shipment] = pickupTestOrder('EXPRESS', 'DELIVERED');
    $shipment->update(['delivered_at' => now()]);

    $response = $this->actingAs($order->customer, 'customer')
        ->getJson(route('shop.account.orders.detail', $order->id))
        ->assertOk();

    $labels = collect($response->json('timeline'))->pluck('label');

    expect($labels)->not->toContain('Listo para recojo en agencia');
    expect($labels)->toContain('En camino');
    expect($labels)->not->toContain('Entregado al courier');
});

test('courier customer timelines include the pickup step only for courier orders', function () {
    [$order] = pickupTestOrder('COURIER', 'SHIPPING');

    app(ShipmentService::class)->markReadyForPickup($order->id);

    $response = $this->actingAs($order->customer, 'customer')
        ->getJson(route('shop.account.orders.detail', $order->id))
        ->assertOk();

    $timeline = collect($response->json('timeline'));
    $pickup = $timeline->firstWhere('label', 'Listo para recojo en agencia');

    expect($pickup)->not->toBeNull();
    expect($pickup['done'])->toBeTrue();
    expect($pickup['date'])->not->toBeNull();
    expect($timeline->pluck('label'))->toContain('Entregado al courier');
    expect($timeline->pluck('label'))->not->toContain('En camino');
});
