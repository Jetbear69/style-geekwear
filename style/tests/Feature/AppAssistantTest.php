<?php

use App\Models\Category;
use App\Models\Collection;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Size;
use App\Services\AppAssistantService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

// El asistente nunca debe llamar a un proveedor real durante las pruebas.
beforeEach(function () {
    config([
        'services.gemini.key' => null,
        'services.groq.key' => null,
    ]);
    Http::preventStrayRequests();
});

function assistantProduct(string $name, string $sku, float $price = 29.90): Product
{
    $category = Category::firstOrCreate(
        ['slug' => 'anime-asistente'],
        ['name' => 'Anime', 'status' => 'ACTIVE'],
    );

    $product = Product::create([
        'category_id' => $category->id,
        'sku' => $sku,
        'name' => $name,
        'slug' => str($name)->slug()->toString(),
        'price' => $price,
        'cost' => 15,
        'status' => 'ACTIVE',
    ]);

    Inventory::create([
        'product_id' => $product->id,
        'current_stock' => 30,
        'minimum_stock' => 5,
    ]);

    return $product;
}

test('el asistente conoce el catalogo y detecta los productos con menor rotacion', function () {
    $bestSeller = assistantProduct('Polo Naruto Hokage', 'AI-001');
    $stale = assistantProduct('Polo Goku y Amigos', 'AI-002');
    $staleTwo = assistantProduct('Polo Guerreros Z', 'AI-003');

    $customer = Customer::create([
        'first_name' => 'Cliente',
        'last_name' => 'Asistente',
        'email' => 'asistente@example.com',
        'password' => 'Secret123',
        'dni' => '12345670',
        'phone' => '999323290',
        'status' => 'ACTIVE',
    ]);

    $size = Size::create(['name' => 'M', 'status' => 'ACTIVE']);

    ProductSize::create([
        'product_id' => $bestSeller->id,
        'size_id' => $size->id,
        'stock' => 10,
        'minimum_stock' => 2,
        'status' => 'ACTIVE',
    ]);

    $order = Order::create([
        'customer_id' => $customer->id,
        'order_number' => 'PED-AI-001',
        'subtotal' => 29.90,
        'discount' => 0,
        'shipping_cost' => 0,
        'total' => 29.90,
        'payment_status' => 'PAID',
        'status' => 'DELIVERED',
        'type' => 'VENTA',
        'payment_method' => 'Yape',
    ]);

    $order->items()->create([
        'product_id' => $bestSeller->id,
        'size_id' => $size->id,
        'quantity' => 3,
        'unit_price' => 29.90,
        'subtotal' => 89.70,
    ]);

    // Forzamos el respaldo local para probar el contexto sin llamar a Groq.
    Cache::put('app_assistant_ai_unavailable', true, now()->addMinute());

    $result = app(AppAssistantService::class)->reply(
        'dame el top 5 de productos que no estan teniendo rotacion',
    );

    expect($result['model'])->toBe('resumen-local')
        ->and($result['reply'])->toContain('Productos con menor rotación')
        ->and($result['reply'])->toContain('Polo Goku y Amigos')
        ->and($result['reply'])->toContain('Polo Guerreros Z')
        ->and($result['reply'])->toContain('AI-002');
});

test('el asistente separa el texto de copia de las marcas de la respuesta', function () {
    config(['services.groq.key' => 'test-key']);
    Cache::forget('app_assistant_ai_unavailable');

    Http::fake([
        'api.groq.com/*' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'content' => "Aquí tienes el texto:\n\n[[COPIA]]\n🔥 Polo Goku edición limitada\n\nCompra ahora.\n[[/COPIA]]\n\nEspero que te sirva.",
                    ],
                ],
            ],
        ]),
    ]);

    $result = app(AppAssistantService::class)->reply('dame un texto de marketing para un polo');

    expect($result['reply'])
        ->not->toContain('[[COPIA]]')
        ->not->toContain('[[/COPIA]]')
        ->toContain('Aquí tienes el texto')
        ->toContain('Espero que te sirva');

    expect($result['copy_text'])
        ->toContain('Polo Goku edición limitada')
        ->not->toContain('Aquí tienes el texto')
        ->not->toContain('Espero que te sirva');
});

test('el contexto del asistente incluye catalogo completo y datos de ventas', function () {
    $product = assistantProduct('Polo Luffy Japan', 'AI-010');

    Cache::put('app_assistant_ai_unavailable', true, now()->addMinute());

    $result = app(AppAssistantService::class)->reply('que productos tengo en el catalogo');

    expect($result['reply'])
        ->toContain('Catálogo (')
        ->toContain($product->sku)
        ->toContain($product->name);
});

test('el contexto incluye descripcion, coleccion, url y limites de alcance del asistente', function () {
    $collection = Collection::create([
        'name' => 'Dragon Ball',
        'slug' => 'dragon-ball',
        'status' => 'ACTIVE',
    ]);

    $product = assistantProduct('Polo Guerreros Z', 'AI-050');
    $product->update([
        'collection_id' => $collection->id,
        'short_description' => 'Camiseta de los Guerreros Z, Goku y amigos.',
    ]);

    config(['services.groq.key' => 'test-key']);
    Cache::forget('app_assistant_ai_unavailable');

    $payload = null;

    Http::fake(function ($request) use (&$payload) {
        $payload = $request->data();

        return Http::response([
            'choices' => [
                ['message' => ['content' => 'Respuesta de prueba']],
            ],
        ]);
    });

    app(AppAssistantService::class)->reply('genera un post para Guerreros Z');

    $system = (string) ($payload['messages'][0]['content'] ?? '');
    $context = (string) ($payload['messages'][1]['content'] ?? '');

    expect($context)
        ->toContain('Camiseta de los Guerreros Z, Goku y amigos.')
        ->toContain('Dragon Ball')
        ->toContain('/productos/polo-guerreros-z');

    expect($system)
        ->toContain('solo respondes preguntas sobre Style Geek Wear')
        ->toContain('No inventes enlaces');
});

test('si el proveedor rechaza el contexto por tamano, reintenta con un catalogo compacto', function () {
    $product = assistantProduct('Polo Guerreros Z', 'AI-060');
    $product->update(['short_description' => 'Camiseta de los Guerreros Z, Goku y amigos.']);

    config(['services.groq.key' => 'test-key']);
    Cache::forget('app_assistant_ai_unavailable');

    $requests = [];

    Http::fake(function ($request) use (&$requests) {
        $requests[] = $request->data();

        if (count($requests) === 1) {
            return Http::response([
                'error' => ['message' => 'Request too large for model on tokens per minute (TPM): Limit 8000'],
            ], 413);
        }

        return Http::response([
            'choices' => [
                ['message' => ['content' => 'Respuesta con contexto compacto']],
            ],
        ]);
    });

    $result = app(AppAssistantService::class)->reply('promociona el Polo Guerreros Z');

    expect($requests)->toHaveCount(2);

    $firstContext = (string) ($requests[0]['messages'][1]['content'] ?? '');
    $secondContext = (string) ($requests[1]['messages'][1]['content'] ?? '');

    expect($firstContext)->toContain('Camiseta de los Guerreros Z, Goku y amigos.');
    expect($secondContext)
        ->toContain('Catálogo (SKU')
        ->not->toContain('Camiseta de los Guerreros Z, Goku y amigos.');
    expect(strlen($secondContext))->toBeLessThan(strlen($firstContext));
    expect($result['reply'])->toContain('Respuesta con contexto compacto');
});
