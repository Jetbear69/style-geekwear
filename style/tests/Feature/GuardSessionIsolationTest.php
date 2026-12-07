<?php

use App\Models\Customer;

function guardCustomer(): Customer
{
    return Customer::create([
        'first_name' => 'Cliente',
        'last_name' => 'Tienda',
        'email' => 'cliente.sesion@example.com',
        'password' => 'Secret123',
        'status' => 'ACTIVE',
    ]);
}

function loginAdmin($test, $admin): void
{
    $test->post('/login', [
        'login' => $admin->email,
        'password' => 'password',
    ])->assertSessionHasNoErrors();
}

function loginShopCustomer($test, Customer $customer): void
{
    $test->post(route('shop.account.login.post'), [
        'email' => $customer->email,
        'password' => 'Secret123',
    ])->assertSessionHasNoErrors();
}

test('logging out of the admin panel keeps the shop customer signed in', function () {
    $admin = adminUser();
    $customer = guardCustomer();

    loginShopCustomer($this, $customer);
    loginAdmin($this, $admin);

    $this->assertAuthenticatedAs($customer, 'customer');
    $this->assertAuthenticatedAs($admin, 'web');

    $this->post(route('logout'))->assertRedirect('/login');

    $this->assertGuest('web');
    $this->assertAuthenticatedAs($customer, 'customer');

    $this->get(route('shop.account.dashboard'))->assertOk();
});

test('logging out of the shop keeps the admin signed in', function () {
    $admin = adminUser();
    $customer = guardCustomer();

    loginAdmin($this, $admin);
    loginShopCustomer($this, $customer);

    $this->assertAuthenticatedAs($customer, 'customer');
    $this->assertAuthenticatedAs($admin, 'web');

    $this->get(route('admin.dashboard'))->assertOk();

    $this->post(route('shop.account.logout'))->assertRedirect('/');

    $this->assertGuest('customer');
    $this->assertAuthenticatedAs($admin, 'web');

    $this->get(route('admin.dashboard'))->assertOk();
});

test('logging out of the shop clears the cart and the coupon', function () {
    $customer = guardCustomer();

    $this->actingAs($customer, 'customer')
        ->withSession([
            'cart' => [
                'key-1' => [
                    'product_id' => 1,
                    'name' => 'Producto de prueba',
                    'price' => 29.90,
                    'quantity' => 2,
                ],
            ],
            'cart_coupon' => 'STYLE10',
            'cart_stock_notice' => 'Aviso pendiente',
        ]);

    $this->post(route('shop.account.logout'))
        ->assertRedirect('/')
        ->assertSessionMissing('cart')
        ->assertSessionMissing('cart_coupon')
        ->assertSessionMissing('cart_stock_notice');
});

test('logging back into the shop restores the cart saved at logout', function () {
    $customer = guardCustomer();

    $this->actingAs($customer, 'customer')
        ->withSession([
            'cart' => [
                'key-1' => [
                    'product_id' => 1,
                    'name' => 'Producto de prueba',
                    'price' => 29.90,
                    'quantity' => 2,
                ],
            ],
            'cart_coupon' => 'STYLE10',
        ]);

    $this->post(route('shop.account.logout'))
        ->assertRedirect('/')
        ->assertSessionMissing('cart');

    loginShopCustomer($this, $customer);

    $this->assertAuthenticatedAs($customer, 'customer');
    $this->assertSame(2, session('cart.key-1.quantity'));
    $this->assertSame('STYLE10', session('cart_coupon'));
});

test('a different customer does not inherit a saved cart', function () {
    $customerA = guardCustomer();
    $customerB = Customer::create([
        'first_name' => 'Otro',
        'last_name' => 'Cliente',
        'email' => 'otro.cliente@example.com',
        'password' => 'Secret123',
        'status' => 'ACTIVE',
    ]);

    $this->actingAs($customerA, 'customer')
        ->withSession([
            'cart' => [
                'key-1' => [
                    'product_id' => 1,
                    'name' => 'Producto de prueba',
                    'price' => 29.90,
                    'quantity' => 2,
                ],
            ],
        ]);

    $this->post(route('shop.account.logout'))->assertRedirect('/');

    loginShopCustomer($this, $customerB);

    $this->assertAuthenticatedAs($customerB, 'customer');
    expect(session()->has('cart'))->toBeFalse();
});

test('logging into the shop does not borrow the admin session', function () {
    $admin = adminUser();
    $customer = guardCustomer();

    loginAdmin($this, $admin);

    $this->get(route('admin.dashboard'))->assertOk();

    loginShopCustomer($this, $customer);

    $this->assertAuthenticatedAs($customer, 'customer');
    $this->assertAuthenticatedAs($admin, 'web');
});
