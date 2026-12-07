<?php

use App\Models\Setting;

test('store settings reject invalid phone and email', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->postJson(route('admin.settings.update-store'), [
            'store_name' => 'Style',
            'store_email' => 'arroba.com@@',
            'store_phone' => 'abc123',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['store_email', 'store_phone']);

    expect(Setting::get('store_email'))->toBeNull();
    expect(Setting::get('store_phone'))->toBeNull();
});

test('store settings accept a nine digit phone and a valid email', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->postJson(route('admin.settings.update-store'), [
            'store_name' => 'Style',
            'store_email' => 'contacto@style.com',
            'store_phone' => '987654321',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect(Setting::get('store_email'))->toBe('contacto@style.com');
    expect(Setting::get('store_phone'))->toBe('987654321');
});

test('receipt settings reject invalid phone and email', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->postJson(route('admin.settings.update-receipt'), [
            'receipt_business_name' => 'Style',
            'receipt_phone' => '98765',
            'receipt_email' => 'correo-invalido',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['receipt_phone', 'receipt_email']);

    expect(Setting::get('receipt_phone'))->toBeNull();
    expect(Setting::get('receipt_email'))->toBeNull();
});
