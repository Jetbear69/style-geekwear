<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\Size;
use Illuminate\Support\Facades\DB;

function walletCheckoutFixture(): array
{
    $customer = Customer::create([
        'first_name' => 'Cliente',
        'last_name' => 'Billetera',
        'email' => 'billetera@example.com',
        'password' => 'Secret123',
        'dni' => '12345678',
        'phone' => '999323288',
        'status' => 'ACTIVE',
    ]);

    $category = Category::create([
        'name' => 'Polos',
        'slug' => 'polos-billetera',
        'status' => 'ACTIVE',
    ]);

    $size = Size::create(['name' => 'M', 'status' => 'ACTIVE']);

    $product = Product::create([
        'category_id' => $category->id,
        'sku' => 'WALLET-001',
        'name' => 'Producto billetera',
        'slug' => 'producto-billetera',
        'price' => 29.90,
        'cost' => 15,
        'status' => 'ACTIVE',
    ]);

    Inventory::create([
        'product_id' => $product->id,
        'current_stock' => 50,
        'minimum_stock' => 0,
    ]);

    $product->variants()->create([
        'size_id' => $size->id,
        'stock' => 50,
        'minimum_stock' => 0,
        'status' => 'ACTIVE',
    ]);

    $cart = collect(range(1, 8))->mapWithKeys(fn ($i) => [
        $product->id.'-'.$size->id.'-'.$i => [
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => 29.90,
            'size_id' => $size->id,
            'quantity' => 1,
            'image' => null,
        ],
    ])->all();

    return [$customer, $size, $cart];
}

function walletCheckoutPayload(Customer $customer, Size $size): array
{
    return [
        'name' => $customer->full_name,
        'dni' => '12345678',
        'email' => $customer->email,
        'phone' => '999323288',
        'shipping_zone' => 'express_lima_norte',
        'ship_point' => 0,
        'payment' => 'yape',
    ];
}

test('yape checkout shows the confirmation step and keeps the order', function () {
    [$customer, $size, $cart] = walletCheckoutFixture();

    $response = $this->actingAs($customer, 'customer')
        ->withSession(['cart' => $cart, 'cart_coupon' => 'STYLE10'])
        ->post(route('cart.checkout.store'), walletCheckoutPayload($customer, $size));

    $response->assertRedirect(route('cart.received'));

    $order = Order::where('customer_id', $customer->id)->first();
    expect($order)->not->toBeNull();
    expect($order->payment_method)->toBe('Yape');
    expect($order->discount)->toBe('23.92');
    expect($order->shipping_cost)->toBe('0.00');
    expect(session('last_order_id'))->toBe($order->id);

    $this->get(route('cart.received'))
        ->assertOk()
        ->assertSee('Confirmación')
        ->assertSee($order->order_number);
});

test('plin checkout also reaches the confirmation step', function () {
    [$customer, $size, $cart] = walletCheckoutFixture();

    $payload = walletCheckoutPayload($customer, $size);
    $payload['payment'] = 'plin';

    $this->actingAs($customer, 'customer')
        ->withSession(['cart' => $cart, 'cart_coupon' => 'STYLE10'])
        ->post(route('cart.checkout.store'), $payload)
        ->assertRedirect(route('cart.received'));

    $order = Order::where('customer_id', $customer->id)->firstOrFail();
    expect($order->payment_method)->toBe('Plin');

    $this->get(route('cart.received'))
        ->assertOk()
        ->assertSee('Confirmación')
        ->assertSee($order->order_number);
});

test('resubmitting a wallet checkout after success does not show an empty cart', function () {
    [$customer, $size, $cart] = walletCheckoutFixture();

    $this->actingAs($customer, 'customer')
        ->withSession(['cart' => $cart, 'cart_coupon' => 'STYLE10'])
        ->post(route('cart.checkout.store'), walletCheckoutPayload($customer, $size))
        ->assertRedirect(route('cart.received'));

    $order = Order::where('customer_id', $customer->id)->firstOrFail();

    $this->post(route('cart.checkout.store'), walletCheckoutPayload($customer, $size))
        ->assertRedirect(route('cart.received'));

    expect(Order::where('customer_id', $customer->id)->count())->toBe(1);
    expect(session('last_order_id'))->toBe($order->id);

    $this->get(route('cart.received'))
        ->assertOk()
        ->assertSee($order->order_number);
});

test('an old confirmed order does not hide a genuinely empty cart', function () {
    [$customer, $size, $cart] = walletCheckoutFixture();

    $this->actingAs($customer, 'customer')
        ->withSession(['cart' => $cart, 'cart_coupon' => 'STYLE10'])
        ->post(route('cart.checkout.store'), walletCheckoutPayload($customer, $size))
        ->assertRedirect(route('cart.received'));

    Order::where('customer_id', $customer->id)->update([
        'created_at' => now()->subHours(2),
    ]);

    $this->post(route('cart.checkout.store'), walletCheckoutPayload($customer, $size))
        ->assertRedirect(route('cart.index'));
});

test('opening the checkout after a successful order shows the confirmation', function () {
    [$customer, $size, $cart] = walletCheckoutFixture();

    $this->actingAs($customer, 'customer')
        ->withSession(['cart' => $cart, 'cart_coupon' => 'STYLE10'])
        ->post(route('cart.checkout.store'), walletCheckoutPayload($customer, $size))
        ->assertRedirect(route('cart.received'));

    $order = Order::where('customer_id', $customer->id)->firstOrFail();

    $this->get(route('cart.checkout'))
        ->assertRedirect(route('cart.received'));

    $this->get(route('cart.received'))
        ->assertOk()
        ->assertSee($order->order_number);
});

test('confirmation still works if last_order_id is missing from the session', function () {
    [$customer, $size, $cart] = walletCheckoutFixture();

    $this->actingAs($customer, 'customer')
        ->withSession(['cart' => $cart, 'cart_coupon' => 'STYLE10'])
        ->post(route('cart.checkout.store'), walletCheckoutPayload($customer, $size))
        ->assertRedirect(route('cart.received'));

    $order = Order::where('customer_id', $customer->id)->firstOrFail();

    session()->forget('last_order_id');

    $this->get(route('cart.received'))
        ->assertOk()
        ->assertSee($order->order_number);
});

test('a duplicate submission with a stale cart reuses the recent order', function () {
    [$customer, $size, $cart] = walletCheckoutFixture();

    $this->actingAs($customer, 'customer')
        ->withSession(['cart' => $cart, 'cart_coupon' => 'STYLE10'])
        ->post(route('cart.checkout.store'), walletCheckoutPayload($customer, $size))
        ->assertRedirect(route('cart.received'));

    $order = Order::where('customer_id', $customer->id)->firstOrFail();

    // Simula un segundo envío que todavía tiene el carrito en memoria
    // (doble clic o sesión que no alcanzó a guardarse).
    $this->withSession(['cart' => $cart, 'cart_coupon' => 'STYLE10'])
        ->post(route('cart.checkout.store'), walletCheckoutPayload($customer, $size))
        ->assertRedirect(route('cart.received'));

    expect(Order::where('customer_id', $customer->id)->count())->toBe(1);
    expect(session('last_order_id'))->toBe($order->id);
});

test('cart quantity cannot exceed the current stock of the selected size', function () {
    [$customer, $size, $cart] = walletCheckoutFixture();

    $key = array_key_first($cart);
    $product = Product::findOrFail($cart[$key]['product_id']);
    $product->variants()->where('size_id', $size->id)->update(['stock' => 3]);

    $this->actingAs($customer, 'customer')
        ->withSession(['cart' => $cart])
        ->postJson(route('cart.update', $key), ['quantity' => 8])
        ->assertOk()
        ->assertJsonPath('quantity', 3);

    expect(session('cart')[$key]['quantity'])->toBe(3);
    expect(session('cart_warning'))->toContain('3 unidades disponibles');
});

test('checkout asks to review the cart when the quantity exceeds the available stock', function () {
    [$customer, $size, $cart] = walletCheckoutFixture();

    $key = array_key_first($cart);
    $cart = [$key => array_merge($cart[$key], ['quantity' => 8])];

    $product = Product::findOrFail($cart[$key]['product_id']);
    $product->variants()->where('size_id', $size->id)->update(['stock' => 7]);

    $this->actingAs($customer, 'customer')
        ->withSession(['cart' => $cart, 'cart_coupon' => 'STYLE10'])
        ->post(route('cart.checkout.store'), walletCheckoutPayload($customer, $size))
        ->assertRedirect(route('cart.checkout'))
        ->assertSessionHasErrors('checkout');

    expect(Order::where('customer_id', $customer->id)->count())->toBe(0);
    expect(session('cart')[$key]['quantity'])->toBe(7);

    $this->get(route('cart.checkout'))
        ->assertOk()
        ->assertSee('7 unidades disponibles');

    $this->post(route('cart.checkout.store'), walletCheckoutPayload($customer, $size))
        ->assertRedirect(route('cart.received'));

    $order = Order::where('customer_id', $customer->id)->firstOrFail();

    expect((int) DB::table('order_items')->where('order_id', $order->id)->sum('quantity'))
        ->toBe(7);
});
