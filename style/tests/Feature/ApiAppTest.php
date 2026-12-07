<?php

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;

test('admin can log in to the mobile API', function () {
    $user = adminUser();

    $response = $this->postJson('/api/app/login', [
        'login' => $user->email,
        'password' => 'password',
        'device_name' => 'tests',
    ]);

    $response->assertOk()->assertJsonStructure(['token', 'user']);

    $this->withHeader('Authorization', 'Bearer '.$response->json('token'))
        ->getJson('/api/app/me')
        ->assertOk()
        ->assertJsonPath('user.email', $user->email);
});

test('users without an admin role cannot log in to the mobile API', function () {
    $user = User::factory()->create();

    $this->postJson('/api/app/login', [
        'login' => $user->email,
        'password' => 'password',
    ])->assertForbidden();
});

test('mobile API rejects tokens from users who lose the admin role', function () {
    $user = adminUser();
    $token = $user->createToken('tests')->plainTextToken;

    $user->roles()->detach();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/app/me')
        ->assertForbidden();
});

test('mobile API requires authentication', function () {
    $this->getJson('/api/app/summary')->assertUnauthorized();
});

test('stock counters stay global when an availability filter is applied', function () {
    Sanctum::actingAs(adminUser());

    $category = Category::create([
        'name' => 'Polos',
        'slug' => 'polos',
        'status' => 'ACTIVE',
    ]);

    $createProduct = function (string $sku, int $stock, int $minimum) use ($category) {
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => $sku,
            'name' => "Producto {$sku}",
            'slug' => strtolower($sku),
            'price' => 29.90,
            'cost' => 15,
            'status' => 'ACTIVE',
        ]);

        Inventory::create([
            'product_id' => $product->id,
            'current_stock' => $stock,
            'minimum_stock' => $minimum,
        ]);

        return $product;
    };

    $createProduct('STK-001', 10, 5);
    $createProduct('STK-002', 3, 5);
    $createProduct('STK-003', 0, 5);

    $this->getJson('/api/app/stock?availability='.urlencode('Stock Bajo'))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('counters.total', 3)
        ->assertJsonPath('counters.available', 1)
        ->assertJsonPath('counters.low_stock', 1)
        ->assertJsonPath('counters.out_of_stock', 1);
});

test('mobile assistant endpoint returns business data instead of asking for catalog data', function () {
    Sanctum::actingAs(adminUser());
    Cache::put('app_assistant_ai_unavailable', true, now()->addMinute());

    $category = Category::create([
        'name' => 'Accesorios',
        'slug' => 'accesorios-api',
        'status' => 'ACTIVE',
    ]);

    $product = Product::create([
        'category_id' => $category->id,
        'sku' => 'API-AI-001',
        'name' => 'Polo Sin Rotacion API',
        'slug' => 'polo-sin-rotacion-api',
        'price' => 29.90,
        'cost' => 15,
        'status' => 'ACTIVE',
    ]);

    Inventory::create([
        'product_id' => $product->id,
        'current_stock' => 12,
        'minimum_stock' => 3,
    ]);

    $response = $this->postJson('/api/app/assistant/chat', [
        'message' => 'dame el top 5 de productos con menor rotacion',
    ])->assertOk()->assertJsonStructure(['reply', 'model']);

    expect($response->json('model'))->toBe('resumen-local')
        ->and($response->json('reply'))->toContain('Polo Sin Rotacion API')
        ->and($response->json('reply'))->toContain('menor rotación');
});

test('mobile assistant endpoint validates the message', function () {
    Sanctum::actingAs(adminUser());

    $this->postJson('/api/app/assistant/chat', ['message' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('message');
});
