<?php

use App\Models\Customer;
use Illuminate\Support\Facades\Hash;

test('storefront pages render', function () {
    $this->get('/')->assertOk();
    $this->get('/productos')->assertOk();
    $this->get('/carrito')->assertOk();
    $this->get('/cuenta/login')->assertOk();
    $this->get('/cuenta/register')->assertOk();
});

test('checkout redirects when the cart is empty', function () {
    $this->get('/carrito/checkout')->assertRedirect(route('cart.index'));
});

test('customers can register and log in', function () {
    $this->post('/cuenta/register', [
        'first_name' => 'Cliente',
        'last_name' => 'Prueba',
        'email' => 'cliente@example.com',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticated('customer');

    auth('customer')->logout();

    $this->post('/cuenta/login', [
        'email' => 'cliente@example.com',
        'password' => 'Password123',
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticated('customer');
});

test('registration cannot claim an existing customer account', function () {
    $customer = Customer::create([
        'first_name' => 'Cliente',
        'last_name' => 'Existente',
        'email' => 'existente@example.com',
        'password' => 'Original123',
        'status' => 'ACTIVE',
    ]);

    $this->post('/cuenta/register', [
        'first_name' => 'Atacante',
        'last_name' => 'Prueba',
        'email' => 'existente@example.com',
        'password' => 'Hijacked123',
        'password_confirmation' => 'Hijacked123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest('customer');
    expect(Hash::check('Original123', $customer->fresh()->password))->toBeTrue();
});

test('shop layout exposes the customer id so browser storage stays per account', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<meta name="customer-id" content="">', false);

    $customer = Customer::create([
        'first_name' => 'Cliente',
        'last_name' => 'Aislado',
        'email' => 'aislado@example.com',
        'password' => 'Secret123',
        'status' => 'ACTIVE',
    ]);

    $this->actingAs($customer, 'customer')
        ->get('/')
        ->assertOk()
        ->assertSee('<meta name="customer-id" content="'.$customer->id.'">', false);
});
