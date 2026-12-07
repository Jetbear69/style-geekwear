<?php

use App\Models\User;

test('profile page is displayed', function () {
    $this->actingAs(adminUser())
        ->get('/admin/profile')
        ->assertOk();
});

test('profile information can be updated', function () {
    $user = adminUser();

    $this->actingAs($user)
        ->patch('/admin/profile', [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.profile.edit', absolute: false));

    $user->refresh();

    expect($user->first_name)->toBe('Test');
    expect($user->last_name)->toBe('User');
    expect($user->email)->toBe('test@example.com');
});

test('user can delete their account', function () {
    $user = adminUser();

    $this->actingAs($user)
        ->delete('/admin/profile', ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login', absolute: false));

    $this->assertGuest();
    expect(User::find($user->id))->toBeNull();
});

test('correct password must be provided to delete the account', function () {
    $user = adminUser();

    $this->actingAs($user)
        ->from('/admin/profile')
        ->delete('/admin/profile', ['password' => 'wrong-password'])
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/admin/profile');

    expect(User::find($user->id))->not->toBeNull();
});
