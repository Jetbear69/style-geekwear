<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\Size;

test('realistic plin checkout with 12 products and coupon reaches confirmation', function () {
    $customer = Customer::create([
        'first_name' => 'Cliente',
        'last_name' => 'Real',
        'email' => 'real.checkout@example.com',
        'password' => 'Secret123',
        'dni' => '12345679',
        'phone' => '999323289',
        'status' => 'ACTIVE',
    ]);

    $category = Category::create([
        'name' => 'Polos reales',
        'slug' => 'polos-reales',
        'status' => 'ACTIVE',
    ]);

    $size = Size::create(['name' => 'M', 'status' => 'ACTIVE']);

    $products = collect(range(1, 12))->map(function ($i) use ($category, $size) {
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'REAL-'.$i,
            'name' => 'Producto real '.$i,
            'slug' => 'producto-real-'.$i,
            'price' => 29.90,
            'cost' => 15,
            'status' => 'ACTIVE',
        ]);

        Inventory::create([
            'product_id' => $product->id,
            'current_stock' => 20,
            'minimum_stock' => 0,
        ]);

        $product->variants()->create([
            'size_id' => $size->id,
            'stock' => 20,
            'minimum_stock' => 0,
            'status' => 'ACTIVE',
        ]);

        return $product;
    });

    $this->post(route('shop.account.login.post'), [
        'email' => $customer->email,
        'password' => 'Secret123',
    ])->assertSessionHasNoErrors();

    foreach ($products as $product) {
        $this->post(route('cart.add', $product->slug), [
            'size' => $size->id,
            'quantity' => 1,
        ])->assertSessionHasNoErrors();
    }

    $this->post(route('cart.coupon'), ['coupon' => 'STYLE10'])
        ->assertSessionHasNoErrors();

    $this->get(route('cart.checkout'))
        ->assertOk()
        ->assertSee('STYLE10');

    $response = $this->post(route('cart.checkout.store'), [
        'name' => $customer->full_name,
        'dni' => '12345679',
        'email' => $customer->email,
        'phone' => '999323289',
        'shipping_zone' => 'express_lima_norte',
        'ship_point' => 0,
        'payment' => 'plin',
    ]);

    $response->assertRedirect(route('cart.received'));

    $order = Order::where('customer_id', $customer->id)->firstOrFail();
    expect($order->items()->count())->toBe(12);
    expect($order->discount)->toBe('35.88');

    $this->get(route('cart.received'))
        ->assertOk()
        ->assertSee('Confirmación')
        ->assertSee($order->order_number);
});
