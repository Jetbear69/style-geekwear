<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Size;
use Illuminate\Support\Facades\DB;

function storefrontProduct(array $attributes): Product
{
    $category = Category::firstOrCreate(
        ['slug' => 'storefront'],
        ['name' => 'Storefront', 'status' => 'ACTIVE'],
    );

    $size = Size::firstOrCreate(['name' => 'M'], ['status' => 'ACTIVE']);

    $stock = (int) ($attributes['stock'] ?? 10);
    unset($attributes['stock']);

    $product = Product::create(array_merge([
        'category_id' => $category->id,
        'sku' => 'FRONT-'.uniqid(),
        'price' => 49.90,
        'cost' => 20,
        'status' => 'ACTIVE',
    ], $attributes));

    Inventory::create([
        'product_id' => $product->id,
        'current_stock' => $stock,
        'minimum_stock' => 0,
    ]);

    $product->variants()->create([
        'size_id' => $size->id,
        'stock' => $stock,
        'minimum_stock' => 0,
        'status' => 'ACTIVE',
    ]);

    return $product;
}

function storefrontOrder(Customer $customer, array $quantitiesByProduct): void
{
    $orderId = DB::table('orders')->insertGetId([
        'customer_id' => $customer->id,
        'order_number' => 'PED-FRONT-'.uniqid(),
        'subtotal' => 100,
        'shipping_cost' => 0,
        'shipping_type' => 'EXPRESS',
        'total' => 100,
        'payment_status' => 'PAID',
        'status' => 'DELIVERED',
        'origin' => 'WEB',
        'type' => 'Venta',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach ($quantitiesByProduct as $productId => $quantity) {
        DB::table('order_items')->insert([
            'order_id' => $orderId,
            'product_id' => $productId,
            'size_id' => null,
            'quantity' => $quantity,
            'unit_price' => 49.90,
            'subtotal' => 49.90 * $quantity,
            'created_at' => now(),
        ]);
    }
}

test('the home best sellers section is ordered by real sold units', function () {
    $customer = Customer::create([
        'first_name' => 'Cliente',
        'last_name' => 'Vitrina',
        'email' => 'vitrina@example.com',
        'password' => 'Secret123',
        'dni' => '12345678',
        'phone' => '999323288',
        'status' => 'ACTIVE',
    ]);

    $bestSeller = storefrontProduct(['name' => 'Polera más vendida', 'slug' => 'polera-mas-vendida']);
    $runnerUp = storefrontProduct(['name' => 'Polera segunda', 'slug' => 'polera-segunda']);
    $noSales = storefrontProduct(['name' => 'Polera sin ventas', 'slug' => 'polera-sin-ventas']);

    storefrontOrder($customer, [
        $bestSeller->id => 12,
        $runnerUp->id => 3,
    ]);

    $response = $this->get(route('shop.home'));

    $response->assertOk()
        ->assertSeeInOrder(['Polera más vendida', 'Polera segunda'])
        ->assertSee('Más vendido');
});

test('the cart data endpoint exposes the available stock of each size', function () {
    $product = storefrontProduct(['name' => 'Polo con stock', 'slug' => 'polo-con-stock', 'stock' => 5]);
    $size = $product->variants()->first()->size;

    $cart = [
        'key-1' => [
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => 49.90,
            'size_id' => $size->id,
            'quantity' => 2,
            'image' => null,
        ],
    ];

    $this->withSession(['cart' => $cart])
        ->getJson(route('cart.data'))
        ->assertOk()
        ->assertJsonPath('items.0.stock', 5)
        ->assertJsonPath('items.0.size_name', $size->name);
});

test('the cart shows the remaining stock next to the selected size', function () {
    $product = storefrontProduct(['name' => 'Polo talla justa', 'slug' => 'polo-talla-justa', 'stock' => 2]);
    $size = $product->variants()->first()->size;
    $product->variants()->update(['minimum_stock' => 1]);

    $cart = [
        'key-2' => [
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => 49.90,
            'size_id' => $size->id,
            'quantity' => 1,
            'image' => null,
        ],
    ];

    $this->withSession(['cart' => $cart])
        ->get(route('cart.index'))
        ->assertOk()
        ->assertSee('Stock disponible: 1')
        ->assertSee('text-amber-500', false);
});

test('the cart marks zero remaining stock in red', function () {
    $product = storefrontProduct(['name' => 'Polo sin stock extra', 'slug' => 'polo-sin-stock-extra', 'stock' => 2]);
    $size = $product->variants()->first()->size;

    $cart = [
        'key-3' => [
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => 49.90,
            'size_id' => $size->id,
            'quantity' => 2,
            'image' => null,
        ],
    ];

    $this->withSession(['cart' => $cart])
        ->get(route('cart.index'))
        ->assertOk()
        ->assertSee('Stock disponible: 0')
        ->assertSee('text-red-600', false);
});
