<?php

test('confirm password screen can be rendered', function () {
    $this->actingAs(adminUser())
        ->get('/confirm-password')
        ->assertOk();
});

test('password can be confirmed', function () {
    $this->actingAs(adminUser())
        ->post('/confirm-password', ['password' => 'password'])
        ->assertRedirect(route('admin.dashboard', absolute: false))
        ->assertSessionHasNoErrors();
});

test('password is not confirmed with an invalid password', function () {
    $this->actingAs(adminUser())
        ->post('/confirm-password', ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password');
});
