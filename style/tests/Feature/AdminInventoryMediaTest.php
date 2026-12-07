<?php

use Illuminate\Support\Facades\DB;

test('admin inventory renders product images using the current host', function () {
    $admin = adminUser();

    DB::table('categories')->insert([
        'id' => 1,
        'name' => 'Polos',
        'slug' => 'polos',
        'status' => 'ACTIVE',
    ]);

    DB::table('products')->insert([
        'id' => 1,
        'category_id' => 1,
        'sku' => 'TEST-001',
        'name' => 'Polo de prueba',
        'slug' => 'polo-de-prueba',
        'price' => 50,
        'cost' => 20,
        'status' => 'ACTIVE',
    ]);

    DB::table('product_images')->insert([
        'product_id' => 1,
        'image_path' => 'products-photos/test.png',
        'is_primary' => true,
    ]);

    DB::table('inventories')->insert([
        'product_id' => 1,
        'current_stock' => 5,
    ]);

    $this->withServerVariables(['HTTP_HOST' => 'shop.test'])
        ->actingAs($admin)
        ->get('http://shop.test/admin/inventory')
        ->assertOk()
        ->assertSee('src="http://shop.test/storage/products-photos/test.png"', false);
});

test('admin inventory SPA response includes every inventory modal', function () {
    $admin = adminUser();

    $response = $this->actingAs($admin)
        ->get('/admin/inventory', ['X-Spa-Navigation' => '1']);

    // DetectAjaxLayout recorta solo el contenido de <main>. Si los modales
    // quedan fuera del layout, la navegación SPA no los trae y no abren
    // hasta refrescar la página.
    $response->assertOk()
        ->assertSee('open-reg-inventory-modal', false)
        ->assertSee('open-edit-inventory-modal', false)
        ->assertSee('open-det-inventory-modal', false)
        ->assertSee('open-mov-inventory-modal', false)
        ->assertDontSee('<main', false);
});
