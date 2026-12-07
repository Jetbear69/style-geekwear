<?php

use Illuminate\Support\Facades\Hash;

test('password can be updated', function () {
    $user = adminUser();

    $this->actingAs($user)
        ->from('/admin/profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/profile');

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update the password', function () {
    $user = adminUser();

    $this->actingAs($user)
        ->from('/admin/profile')
        ->put('/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasErrorsIn('updatePassword', 'current_password')
        ->assertRedirect('/admin/profile');
});
