<?php

use App\Services\ProductService;
use Illuminate\Support\Facades\DB;

function integrityProduct(array $attributes = []): int
{
    $categoryId = DB::table('categories')->where('slug', 'integridad')->value('id');

    if (! $categoryId) {
        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Integridad',
            'slug' => 'integridad',
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    return DB::table('products')->insertGetId(array_merge([
        'category_id' => $categoryId,
        'sku' => 'INT-'.uniqid(),
        'name' => 'Polo de integridad',
        'slug' => 'polo-integridad-'.uniqid(),
        'price' => 50,
        'cost' => 20,
        'status' => 'ACTIVE',
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributes));
}

function integrityCategory(string $slug): int
{
    return DB::table('categories')->insertGetId([
        'name' => ucfirst($slug),
        'slug' => $slug,
        'status' => 'ACTIVE',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

test('el catalogo no duplica un producto con dos imagenes primarias', function () {
    $productId = integrityProduct();

    DB::table('product_images')->insert([
        [
            'product_id' => $productId,
            'image_path' => 'products-photos/primera.png',
            'sort_order' => 1,
            'is_primary' => 1,
        ],
        [
            'product_id' => $productId,
            'image_path' => 'products-photos/segunda.png',
            'sort_order' => 1,
            'is_primary' => 1,
        ],
    ]);

    $rows = app(ProductService::class)->buildQuery()->get();

    expect($rows)->toHaveCount(1)
        ->and($rows->first()->primary_image)->toBe('products-photos/primera.png');
});

test('el SKU no cambia al editar un producto', function () {
    $admin = adminUser();
    $categoryId = integrityCategory('sku-inmutable');
    $productId = integrityProduct([
        'category_id' => $categoryId,
        'sku' => 'ST-AN-99999',
    ]);

    DB::table('inventories')->insert([
        'product_id' => $productId,
        'current_stock' => 5,
        'minimum_stock' => 0,
        'availability' => 'EN STOCK',
    ]);

    $this->actingAs($admin)
        ->putJson(route('admin.inventory.update', $productId), [
            'name' => 'Polo renombrado',
            'sku' => 'ST-AN-00001',
            'category_id' => $categoryId,
            'collection_id' => null,
            'color_id' => null,
            'price' => 50,
            'cost' => 20,
            'status' => 'ACTIVE',
            'gender' => 'MAN',
            'variants' => json_encode([]),
        ])
        ->assertOk();

    expect(DB::table('products')->where('id', $productId)->value('sku'))
        ->toBe('ST-AN-99999');
});

test('no se puede eliminar una categoria con productos asociados', function () {
    $admin = adminUser();
    $categoryId = integrityCategory('categoria-en-uso');
    integrityProduct(['category_id' => $categoryId]);

    $this->actingAs($admin)
        ->deleteJson(route('admin.categories.destroy', $categoryId))
        ->assertStatus(422)
        ->assertJsonPath('message', fn ($message) => str_contains($message, 'productos asociados'));

    expect(DB::table('categories')->where('id', $categoryId)->whereNull('deleted_at')->exists())
        ->toBeTrue();
});

test('no se puede eliminar una coleccion con productos asociados', function () {
    $admin = adminUser();
    $collectionId = DB::table('collections')->insertGetId([
        'name' => 'Coleccion en uso',
        'slug' => 'coleccion-en-uso',
        'status' => 'ACTIVE',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    integrityProduct(['collection_id' => $collectionId]);

    $this->actingAs($admin)
        ->deleteJson(route('admin.collections.destroy', $collectionId))
        ->assertStatus(422)
        ->assertJsonPath('message', fn ($message) => str_contains($message, 'productos asociados'));

    expect(DB::table('collections')->where('id', $collectionId)->whereNull('deleted_at')->exists())
        ->toBeTrue();
});
