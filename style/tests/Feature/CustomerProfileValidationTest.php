<?php

use App\Models\Customer;

function profileCustomer(): Customer
{
    return Customer::create([
        'first_name' => 'Cliente',
        'last_name' => 'Demo',
        'email' => 'perfil@example.com',
        'password' => 'Secret123',
        'phone' => '999999999',
    ]);
}

test('customer profile rejects numbers in names and letters in phone', function () {
    $customer = profileCustomer();

    $this->actingAs($customer, 'customer')
        ->put(route('shop.account.settings.update'), [
            'first_name' => 'Cliente123',
            'last_name' => 'Demo323',
            'email' => $customer->email,
            'phone' => '999999999x',
        ])
        ->assertSessionHasErrors(['first_name', 'last_name', 'phone']);

    expect($customer->fresh()->first_name)->toBe('Cliente');
});

test('customer profile accepts accented names and formatted phones', function () {
    $customer = profileCustomer();

    $this->actingAs($customer, 'customer')
        ->put(route('shop.account.settings.update'), [
            'first_name' => 'María José',
            'last_name' => "O'Connor-Pérez",
            'email' => $customer->email,
            'dni' => '12345678',
            'phone' => '+51 999 999 999',
        ])
        ->assertSessionHasNoErrors();

    $customer->refresh();

    expect($customer->first_name)->toBe('María José');
    expect($customer->last_name)->toBe("O'Connor-Pérez");
    expect($customer->phone)->toBe('+51 999 999 999');
});

test('customer profile rejects phones with too few or too many digits', function () {
    $customer = profileCustomer();

    $this->actingAs($customer, 'customer')
        ->put(route('shop.account.settings.update'), [
            'first_name' => 'Cliente',
            'last_name' => 'Demo',
            'email' => $customer->email,
            'phone' => '12345',
        ])
        ->assertSessionHasErrors('phone');

    $this->actingAs($customer, 'customer')
        ->put(route('shop.account.settings.update'), [
            'first_name' => 'Cliente',
            'last_name' => 'Demo',
            'email' => $customer->email,
            'phone' => '1234567890123456',
        ])
        ->assertSessionHasErrors('phone');
});
