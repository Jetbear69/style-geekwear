<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Support\Coupon;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AppAssistantService
{
    public function reply(string $message, array $history = []): array
    {
        $context = $this->businessContext(query: $message);
        $rateLimited = false;

        if (! Cache::get('app_assistant_ai_unavailable')) {
            foreach ($this->providers() as $provider) {
                $text = null;

                try {
                    $text = $this->askProvider($provider, $message, $history, $context);
                } catch (\RuntimeException $error) {
                    if (in_array($error->getCode(), [413, 429], true)) {
                        $rateLimited = true;
                    }

                    if ($error->getCode() === 413) {
                        // El plan gratuito limita los tokens por minuto (TPM).
                        // Reintentamos con el catálogo compacto para no dejar
                        // al usuario sin respuesta.
                        Log::warning('StyleIA: contexto grande, reintentando compacto.', [
                            'provider' => $provider['name'],
                        ]);

                        try {
                            $text = $this->askProvider(
                                $provider,
                                $message,
                                $history,
                                $this->businessContext(detailed: false, query: $message),
                            );
                        } catch (\Throwable $retryError) {
                            if (in_array($retryError->getCode(), [413, 429], true)) {
                                $rateLimited = true;
                            }

                            Log::warning('StyleIA: reintento compacto falló.', [
                                'provider' => $provider['name'],
                                'exception' => $retryError->getMessage(),
                            ]);
                        }
                    } else {
                        Log::warning('StyleIA: proveedor no disponible.', [
                            'provider' => $provider['name'],
                            'code' => $error->getCode(),
                            'exception' => $error->getMessage(),
                        ]);
                    }
                } catch (\Throwable $error) {
                    Log::warning('StyleIA: proveedor no disponible.', [
                        'provider' => $provider['name'],
                        'exception' => $error->getMessage(),
                    ]);
                }

                if (is_string($text) && trim($text) !== '') {
                    Cache::forget('app_assistant_ai_unavailable');

                    $parsed = $this->splitCopyText($text);

                    return [
                        'reply' => $parsed['reply'],
                        'copy_text' => $parsed['copy_text'],
                        'model' => $provider['name'].':'.$provider['model'],
                    ];
                }
            }

            if ($rateLimited) {
                return [
                    'reply' => "⏳ **Estoy recibiendo muchas consultas seguidas.**\n\n"
                        .'Los proveedores gratuitos limitan los tokens por minuto. '
                        .'Espera alrededor de 40 segundos y vuelve a preguntar; '
                        .'no se perdió nada de la conversación.',
                    'copy_text' => null,
                    'model' => 'limite-local',
                ];
            }

            Cache::put('app_assistant_ai_unavailable', true, now()->addMinute());
        }

        return [
            'reply' => $this->localReply($message, $context),
            'copy_text' => null,
            'model' => 'resumen-local',
        ];
    }

    /**
     * Proveedores de IA en orden de preferencia. Se usa el primero que
     * responda: Gemini principal y Groq como respaldo.
     *
     * @return array<int, array{name: string, key: string, model: string, url: string}>
     */
    private function providers(): array
    {
        $providers = [];

        $geminiKey = (string) config('services.gemini.key');
        if ($geminiKey !== '' && ! Cache::get('app_assistant_provider_off_gemini')) {
            $providers[] = [
                'name' => 'gemini',
                'key' => $geminiKey,
                'model' => (string) config('services.gemini.model', 'gemini-2.5-flash'),
                'url' => (string) config(
                    'services.gemini.url',
                    'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',
                ),
            ];
        }

        $groqKey = (string) config('services.groq.key');
        if ($groqKey !== '' && ! Cache::get('app_assistant_provider_off_groq')) {
            $providers[] = [
                'name' => 'groq',
                'key' => $groqKey,
                'model' => (string) config('services.groq.model', 'openai/gpt-oss-120b'),
                'url' => (string) config(
                    'services.groq.url',
                    'https://api.groq.com/openai/v1/chat/completions',
                ),
            ];
        }

        return $providers;
    }

    /**
     * Separa el texto que el usuario debe copiar del resto de la respuesta.
     * La IA envuelve los entregables entre [[COPIA]] y [[/COPIA]].
     *
     * @return array{reply: string, copy_text: ?string}
     */
    private function splitCopyText(string $text): array
    {
        $copy = null;

        // Aceptamos variantes de espaciado y mayúsculas, y varios bloques
        // (por ejemplo, un copy para Instagram y otro para WhatsApp).
        if (preg_match_all('/\[\[\s*COPIA\s*\]\](.*?)\[\[\s*\/\s*COPIA\s*\]\]/si', $text, $matches)) {
            $blocks = array_values(array_filter(
                array_map('trim', $matches[1]),
                fn (string $block): bool => $block !== '',
            ));

            if ($blocks !== []) {
                $copy = implode("\n\n", $blocks);
            }
        }

        $reply = trim((string) preg_replace('/\[\[\s*\/?\s*COPIA\s*\]\]/si', '', $text));

        return [
            'reply' => $reply,
            'copy_text' => $copy,
        ];
    }

    /**
     * @param  array{name: string, key: string, model: string, url: string}  $provider
     */
    private function askProvider(array $provider, string $message, array $history, string $context): ?string
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'Eres StyleIA, analista de negocio y estratega de marketing de Style Geek Wear, '
                    .'una tienda de ropa geek/anime en Perú. '
                    .'Recibes un corte completo y actualizado de la base de datos: catálogo con precios, costos y stock, '
                    .'ventas por producto y por día, rotación, márgenes, clientes, pagos, envíos y pedidos. '
                    .'Reglas obligatorias: '
                    .'1) Usa siempre los datos entregados y haz los cálculos que hagan falta (rankings, promedios, márgenes, proyecciones). '
                    .'2) Nunca digas que no tienes información si el dato está en el contexto; si algo no aparece, dilo solo entonces. '
                    .'3) Para preguntas de rotación usa el ranking de menor rotación o el catálogo completo, y explica el criterio. '
                    .'4) Puedes proponer estrategias de marketing, campañas, promociones, precios, bundles y Calendario de contenidos. '
                    .'5) Cuando pidan textos para redes sociales, entrégalos listos para copiar, con gancho, cuerpo, llamada a la acción, '
                    .'emojis y hashtags apropiados, y envuélvelos entre las etiquetas [[COPIA]] y [[/COPIA]]. '
                    .'6) Responde en español, en markdown, con títulos y viñetas, y sé concreto: nombres de productos, cifras en soles (S/) y acciones. '
                    .'7) No inventes cifras que no estén en los datos. '
                    .'8) Usa tablas markdown solo cuando compares 3 o más elementos y limítalas a las 4 columnas imprescindibles '
                    .'(por ejemplo: Producto, Stock, Rotación, Acción). Evita columnas redundantes o que quepan en una viñeta. '
                    .'9) Dentro de [[COPIA]] y [[/COPIA]] coloca únicamente el texto que el usuario va a copiar: sin tablas, sin explicaciones ni análisis. '
                    .'10) El catálogo incluye la colección de cada producto y una sección con la descripción y URL real '
                    .'de los productos relacionados con la pregunta. Úsalas para entender la temática: '
                    .'por ejemplo, "Polo Guerreros Z" pertenece a Dragon Ball y representa a Goku y sus aliados. '
                    .'Nunca respondas solo con el título si la descripción o la colección aportan contexto. '
                    .'11) Para enlazar un producto concatena la URL base del contexto con su ruta /productos/slug, '
                    .'o usa la URL real de la sección de detalle. No inventes enlaces ni escribas placeholders '
                    .'como "[enlace a la tienda]". '
                    .'12) Alcance: solo respondes preguntas sobre Style Geek Wear y su gestión '
                    .'(catálogo, ventas, stock, clientes, pedidos, envíos, marketing, precios y operaciones). '
                    .'Si la pregunta es de otro tema (política, deportes, actualidad, conocimiento general, etc.), '
                    .'no la respondas: indica brevemente que solo puedes ayudar con el negocio y ofrece una alternativa relacionada. '
                    .'13) No afirmes conocer hechos posteriores a tu fecha de corte; si el tema no es del negocio, aplica la regla 12. '
                    .'14) Para promociones y cupones usa únicamente la sección "Promociones y cupones" del contexto. '
                    .'Indica el código, el porcentaje y la fecha de vencimiento tal como aparecen; nunca ofrezcas un cupón marcado como VENCIDO.',
            ],
        ];

        // Solo los últimos turnos y con un tamaño acotado: el historial
        // completo consume el límite de tokens por minuto de los proveedores.
        $recentHistory = array_slice($history, -4);

        foreach ($recentHistory as $item) {
            $role = ($item['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $text = trim((string) ($item['text'] ?? ''));

            if ($text === '') {
                continue;
            }

            $messages[] = [
                'role' => $role,
                'content' => Str::limit($text, 500, '…'),
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => "Datos actuales del negocio:\n{$context}\n\nPregunta del administrador: {$message}",
        ];

        $response = Http::timeout(60)
            ->connectTimeout(10)
            ->withHeaders([
                'Authorization' => "Bearer {$provider['key']}",
                'Content-Type' => 'application/json',
                'User-Agent' => 'style-ops-ai-assistant/1.0',
            ])
            ->post($provider['url'], [
                'model' => $provider['model'],
                'messages' => $messages,
                'temperature' => 0.4,
                'max_tokens' => 1400,
                'stream' => false,
            ]);

        if ($response->failed()) {
            Log::warning('El proveedor de IA respondió con error.', [
                'provider' => $provider['name'],
                'status' => $response->status(),
                'body' => $response->json('error.message'),
            ]);

            if ($response->status() === 413) {
                throw new \RuntimeException(
                    'El contexto supera el límite de tokens por minuto.',
                    413,
                );
            }

            if ($response->status() === 429) {
                $code = (string) $response->json('error.code');
                $errorMessage = (string) $response->json('error.message');

                // Si la cuenta se quedó sin créditos, no tiene sentido seguir
                // intentando con ese proveedor.
                if (str_contains($errorMessage, 'credit_balance_exhausted')
                    || str_contains($errorMessage, 'insufficient_quota')
                    || str_contains($code, 'insufficient_quota')) {
                    Cache::put('app_assistant_provider_off_'.$provider['name'], true, now()->addDay());
                }

                throw new \RuntimeException(
                    'Se alcanzó el límite de consultas por minuto.',
                    429,
                );
            }

            return null;
        }

        $data = $response->json();
        $text = $data['choices'][0]['message']['content'] ?? null;

        return is_string($text) ? trim($text) : null;
    }

    private function localReply(string $message, string $context): string
    {
        $lines = explode("\n", $context);
        $normalized = mb_strtolower($message);

        $sections = [
            'cupon' => 'Promociones y cupones',
            'cupón' => 'Promociones y cupones',
            'promocion' => 'Promociones y cupones',
            'promoción' => 'Promociones y cupones',
            'descuento' => 'Promociones y cupones',
            'oferta' => 'Promociones y cupones',
            'stock' => 'Productos con stock bajo',
            'inventario' => 'Productos con stock bajo',
            'rotacion' => 'Productos con menor rotación',
            'menos vendido' => 'Productos con menor rotación',
            'catalogo' => 'Catálogo (',
            'producto' => 'Catálogo (',
            'pedido' => 'Pedidos recientes',
            'orden' => 'Pedidos recientes',
            'vendido' => 'Más vendidos del mes',
            'venta' => 'Más vendidos del mes',
        ];

        $headerEnd = count($lines);
        foreach ($lines as $index => $line) {
            if (str_starts_with($line, 'Ventas de los últimos 7 días:')) {
                $headerEnd = $index;
                break;
            }
        }

        $selected = array_slice($lines, 0, $headerEnd);
        $matched = null;

        foreach ($sections as $needle => $heading) {
            if (str_contains($normalized, $needle)) {
                $matched = $heading;
                break;
            }
        }

        if ($matched === null) {
            $matched = 'Productos con stock bajo';
        }

        $start = null;
        foreach ($lines as $index => $line) {
            if (str_starts_with($line, $matched)) {
                $start = $index;
                break;
            }
        }

        if ($start !== null) {
            $end = count($lines);
            foreach ($lines as $index => $line) {
                if ($index > $start && preg_match('/^[A-ZÁÉÍÓÚÑ][\wáéíóúñ ]+:/u', $line)) {
                    $end = $index;
                    break;
                }
            }

            $selected = array_merge($selected, array_slice($lines, $start, $end - $start));
        }

        $body = trim(implode("\n", array_filter($selected, fn ($line) => trim($line) !== '')));

        return "La IA no está disponible en este momento, pero estos datos sí están actualizados:\n\n{$body}\n\nPuedes intentar de nuevo en unos segundos.";
    }

    /**
     * @param  bool  $detailed  El modo compacto se usa cuando Groq rechaza la
     *                          petición por exceder su límite de tokens.
     * @param  string  $query   Pregunta del administrador: se usa para incluir
     *                          el detalle (descripción y URL) solo de los
     *                          productos relacionados.
     */
    private function businessContext(bool $detailed = true, string $query = ''): string
    {
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();
        $week = $now->copy()->startOfWeek();
        $month = $now->copy()->startOfMonth();
        $last30 = $now->copy()->subDays(30);

        $paid = Order::query()
            ->where('orders.payment_status', 'PAID')
            ->where('orders.status', '!=', 'CANCEL');

        $salesToday = (float) (clone $paid)->where('created_at', '>=', $today)->sum('total');
        $salesWeek = (float) (clone $paid)->where('created_at', '>=', $week)->sum('total');
        $salesMonth = (float) (clone $paid)->where('created_at', '>=', $month)->sum('total');
        $ordersMonth = (clone $paid)->where('created_at', '>=', $month)->count();
        $avgTicket = $ordersMonth > 0 ? $salesMonth / $ordersMonth : 0;

        $pendingOrders = Order::whereIn('status', ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP'])->count();
        $pendingPayments = Order::where('payment_status', 'PENDING')->where('status', '!=', 'CANCEL')->count();
        $inTransit = Shipment::where('shipment_status', 'SHIPPING')->count();
        $deliveredMonth = Order::where('status', 'DELIVERED')->where('updated_at', '>=', $month)->count();

        $dailySales = (clone $paid)
            ->where('created_at', '>=', $now->copy()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as orders, SUM(total) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $dailyLines = collect(range(6, 0))->map(function (int $daysAgo) use ($now, $dailySales) {
            $date = $now->copy()->subDays($daysAgo);
            $row = $dailySales->get($date->format('Y-m-d'));

            return sprintf(
                '%s: S/ %s (%d pedidos)',
                $date->isoFormat('ddd D MMM'),
                number_format((float) ($row->total ?? 0), 2, '.', ','),
                (int) ($row->orders ?? 0),
            );
        })->implode("\n");

        $paymentMethods = (clone $paid)
            ->where('created_at', '>=', $month)
            ->selectRaw('COALESCE(payment_method, "Sin método") as method, COUNT(*) as orders, SUM(total) as total')
            ->groupBy('method')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => sprintf('%s: %d pedidos, S/ %s', $row->method, $row->orders, number_format((float) $row->total, 2, '.', ',')))
            ->implode("\n");

        $categorySales = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('orders.payment_status', 'PAID')
            ->where('orders.status', '!=', 'CANCEL')
            ->where('orders.created_at', '>=', $month)
            ->selectRaw('COALESCE(categories.name, "Sin categoría") as category, SUM(order_items.quantity) as units, SUM(order_items.subtotal) as revenue')
            ->groupBy('category')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => sprintf('%s: %d unidades, S/ %s', $row->category, $row->units, number_format((float) $row->revenue, 2, '.', ',')))
            ->implode("\n");

        $customersTotal = Customer::count();
        $customersNew = Customer::where('created_at', '>=', $month)->count();
        $recurringCustomers = (clone $paid)
            ->whereNotNull('customer_id')
            ->selectRaw('customer_id')
            ->groupBy('customer_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();
        $topCustomers = (clone $paid)
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->selectRaw('customers.first_name, customers.last_name, COUNT(*) as orders, SUM(orders.total) as total')
            ->groupBy('customers.first_name', 'customers.last_name')
            ->orderByDesc('total')
            ->take(5)
            ->get()
            ->map(fn ($row) => sprintf('%s %s: %d pedidos, S/ %s', $row->first_name, $row->last_name, $row->orders, number_format((float) $row->total, 2, '.', ',')))
            ->implode("\n");

        $inventories = Inventory::with('product')->get();
        $unitsInStock = (int) $inventories->sum('current_stock');
        $inventoryCost = (float) $inventories->sum(fn (Inventory $inventory) => $inventory->current_stock * (float) ($inventory->product?->cost ?? 0));
        $inventoryPrice = (float) $inventories->sum(fn (Inventory $inventory) => $inventory->current_stock * (float) ($inventory->product?->price ?? 0));

        $lowStock = $inventories
            ->filter(fn (Inventory $inventory) => $inventory->current_stock > 0 && $inventory->minimum_stock > 0 && $inventory->current_stock <= $inventory->minimum_stock)
            ->sortBy('current_stock')
            ->take(10)
            ->map(fn (Inventory $inventory) => sprintf(
                '%s (%s): %d unidades, mínimo %d',
                $inventory->product?->name ?? 'Producto',
                $inventory->product?->sku ?? 'sin SKU',
                $inventory->current_stock,
                $inventory->minimum_stock,
            ))
            ->implode("\n");

        $outOfStock = $inventories
            ->filter(fn (Inventory $inventory) => $inventory->current_stock <= 0)
            ->take(10)
            ->map(fn (Inventory $inventory) => sprintf(
                '%s (%s)',
                $inventory->product?->name ?? 'Producto',
                $inventory->product?->sku ?? 'sin SKU',
            ))
            ->implode("\n");

        $salesTotals = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', 'CANCEL')
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as units_total, SUM(order_items.subtotal) as revenue_total, MAX(orders.created_at) as last_sale')
            ->groupBy('order_items.product_id')
            ->get()
            ->keyBy('product_id');

        $sales30 = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', 'CANCEL')
            ->where('orders.created_at', '>=', $last30)
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as units_30d')
            ->groupBy('order_items.product_id')
            ->pluck('units_30d', 'product_id');

        $stockByProduct = $inventories->pluck('current_stock', 'product_id');

        $catalog = Product::with(['category', 'collection'])
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) use ($salesTotals, $sales30, $stockByProduct) {
                $totals = $salesTotals->get($product->id);
                $units30 = (int) ($sales30[$product->id] ?? 0);
                $unitsTotal = (int) ($totals->units_total ?? 0);
                $revenueTotal = (float) ($totals->revenue_total ?? 0);
                $lastSale = $totals?->last_sale ? Carbon::parse($totals->last_sale)->format('Y-m-d') : 'nunca';
                $stock = (int) ($stockByProduct[$product->id] ?? 0);
                $price = (float) $product->price;
                $cost = (float) $product->cost;
                $margin = $price > 0 ? (int) round((($price - $cost) / $price) * 100) : 0;
                $rotation = $units30 === 0 ? 'SIN VENTAS 30d' : ($units30 <= 2 ? 'MUY BAJA' : 'NORMAL');

                return [
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'category' => $product->category?->name ?? 'Sin categoría',
                    'collection' => $product->collection?->name ?? 'Sin colección',
                    'description' => trim((string) $product->short_description),
                    'url' => url('productos/'.$product->slug),
                    'price' => $price,
                    'cost' => $cost,
                    'margin' => $margin,
                    'stock' => $stock,
                    'units_30d' => $units30,
                    'units_total' => $unitsTotal,
                    'revenue_total' => $revenueTotal,
                    'last_sale' => $lastSale,
                    'rotation' => $rotation,
                ];
            });

        // El plan gratuito de Groq limita los tokens por minuto, así que el
        // catálogo va compacto y el detalle (descripción y URL) se reserva
        // para los productos relacionados con la pregunta.
        $catalogLines = $catalog
            ->map(fn (array $row) => sprintf(
                '%s | %s | %s/%s | /productos/%s | S/%s | stock %d | 30d %d | %s',
                $row['sku'],
                $row['name'],
                $row['category'],
                $row['collection'],
                $row['slug'],
                number_format($row['price'], 2, '.', ','),
                $row['stock'],
                $row['units_30d'],
                $row['rotation'],
            ))
            ->implode("\n");

        // Índice de colecciones: da contexto temático sin gastar tokens
        // repitiendo las descripciones de los 45 productos.
        $collectionsIndex = $catalog
            ->groupBy('collection')
            ->map(fn ($rows, $collection) => $collection.' ('.$rows->count().')')
            ->implode(', ');

        $productDetails = '';
        if ($detailed) {
            $productDetails = $this->relevantProductDetails($catalog, $query);
        }

        $lowRotation = $catalog
            ->sortBy([
                ['units_30d', 'asc'],
                ['units_total', 'asc'],
                ['stock', 'desc'],
            ])
            ->take(10)
            ->map(fn (array $row) => sprintf(
                '%s (%s): %d unidades en 30 días, %d en total, stock %d, última venta %s',
                $row['name'],
                $row['sku'],
                $row['units_30d'],
                $row['units_total'],
                $row['stock'],
                $row['last_sale'],
            ))
            ->implode("\n");

        $topProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.payment_status', 'PAID')
            ->where('orders.status', '!=', 'CANCEL')
            ->where('orders.created_at', '>=', $month)
            ->selectRaw('products.name, products.sku, SUM(order_items.quantity) as units, SUM(order_items.subtotal) as revenue')
            ->groupBy('products.name', 'products.sku')
            ->orderByDesc('units')
            ->take(10)
            ->get()
            ->map(fn ($row) => sprintf('%s (%s): %d unidades, S/ %s', $row->name, $row->sku, $row->units, number_format((float) $row->revenue, 2, '.', ',')))
            ->implode("\n");

        $couponLines = collect(Coupon::all())
            ->map(function (array $coupon) use ($now): string {
                $percent = number_format(Coupon::percent($coupon), 0);
                $expires = Coupon::expirationLabel($coupon);
                $status = Coupon::isActive($coupon, $now)
                    ? 'VIGENTE hasta el '.$expires.' inclusive'
                    : 'VENCIDO el '.$expires;

                return sprintf(
                    '%s: %s%% de descuento en el carrito. %s.',
                    $coupon['code'] ?? 'CUPÓN',
                    $percent,
                    $status,
                );
            })
            ->implode("\n");

        $recentOrders = Order::with('customer')
            ->latest()
            ->take(8)
            ->get()
            ->map(fn (Order $order) => sprintf(
                '%s - %s - S/ %s - %s - %s',
                $order->order_number,
                $order->customer?->full_name ?? 'Cliente',
                number_format((float) $order->total, 2, '.', ','),
                $order->status_label,
                $order->payment_status_label,
            ))
            ->implode("\n");

        return implode("\n", [
            'Fecha y hora: '.$now->isoFormat('D [de] MMMM [de] YYYY, HH:mm'),
            'Moneda: soles peruanos (S/).',
            '',
            'Resumen de ventas (solo pedidos pagados y no cancelados):',
            'Ventas de hoy: S/ '.number_format($salesToday, 2, '.', ','),
            'Ventas de la semana: S/ '.number_format($salesWeek, 2, '.', ','),
            'Ventas del mes: S/ '.number_format($salesMonth, 2, '.', ','),
            'Pedidos pagados del mes: '.$ordersMonth,
            'Ticket promedio del mes: S/ '.number_format($avgTicket, 2, '.', ','),
            'Ventas de los últimos 7 días:',
            $dailyLines,
            'Ventas por método de pago (mes):',
            $paymentMethods !== '' ? $paymentMethods : 'sin ventas',
            'Ventas por categoría (mes):',
            $categorySales !== '' ? $categorySales : 'sin ventas',
            '',
            'Operaciones:',
            'Pedidos pendientes de atención: '.$pendingOrders,
            'Pedidos con pago pendiente: '.$pendingPayments,
            'Envíos en tránsito: '.$inTransit,
            'Pedidos entregados este mes: '.$deliveredMonth,
            '',
            'Clientes:',
            'Clientes registrados: '.$customersTotal,
            'Clientes nuevos del mes: '.$customersNew,
            'Clientes recurrentes (más de un pedido pagado): '.$recurringCustomers,
            'Top clientes por gasto:',
            $topCustomers !== '' ? $topCustomers : 'sin datos',
            '',
            'Inventario:',
            'Productos activos: '.$catalog->count(),
            'Unidades en stock: '.$unitsInStock,
            'Valor del inventario a costo: S/ '.number_format($inventoryCost, 2, '.', ','),
            'Valor del inventario a precio de venta: S/ '.number_format($inventoryPrice, 2, '.', ','),
            'Productos con stock bajo:',
            $lowStock !== '' ? $lowStock : 'ninguno',
            'Productos agotados:',
            $outOfStock !== '' ? $outOfStock : 'ninguno',
            '',
            'Productos con menor rotación (menos unidades vendidas en 30 días; incluye pedidos no cancelados):',
            $lowRotation !== '' ? $lowRotation : 'sin productos',
            '',
            'Más vendidos del mes:',
            $topProducts !== '' ? $topProducts : 'sin ventas',
            '',
            'Pedidos recientes:',
            $recentOrders !== '' ? $recentOrders : 'sin pedidos',
            '',
            'Promociones y cupones (usa solo esta información para temas de descuentos):',
            $couponLines !== '' ? $couponLines : 'sin cupones configurados',
            '',
            'Colecciones: '.($collectionsIndex !== '' ? $collectionsIndex : 'sin colecciones'),
            '',
            'Catálogo (SKU | nombre | categoría/colección | ruta | precio | stock | vendidos 30d | rotación). '
                .'La URL completa de cada producto es '.url('/').' + la ruta indicada:',
            $catalogLines !== '' ? $catalogLines : 'sin productos',
            ...($productDetails !== ''
                ? ['', 'Detalle de los productos relacionados con la pregunta (descripción y URL real):', $productDetails]
                : []),
        ]);
    }

    /**
     * Mini-búsqueda de productos relacionados con la pregunta. Devuelve la
     * descripción y la URL real solo de esos productos, no de todo el
     * catálogo, para respetar el límite de tokens de Groq.
     *
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $catalog
     */
    private function relevantProductDetails($catalog, string $query, int $limit = 8): string
    {
        $normalize = fn (string $value): string => Str::lower(Str::ascii($value));

        $stopWords = [
            'que', 'quien', 'quién', 'como', 'cómo', 'cual', 'cuál', 'para', 'por', 'con', 'los', 'las',
            'del', 'una', 'uno', 'unos', 'unas', 'este', 'esta', 'estos', 'estas', 'mis', 'mi', 'me',
            'mas', 'más', 'pero', 'sus', 'sea', 'ser', 'hoy', 'mes', 'semana', 'dia', 'día', 'ahora',
            'genera', 'generar', 'crea', 'crear', 'haz', 'hacer', 'dame', 'dar', 'quiero', 'necesito',
            'publicacion', 'publicación', 'publicaciones', 'post', 'posts', 'contenido', 'copy', 'texto',
            'facebook', 'instagram', 'tiktok', 'whatsapp', 'redes', 'sociales', 'social',
            'producto', 'productos', 'polo', 'polos', 'camiseta', 'camisetas', 'prenda', 'prendas',
            'venta', 'ventas', 'vender', 'vende', 'promocionar', 'promociona', 'promocion',
            'stock', 'catalogo', 'catálogo', 'inventario', 'negocio', 'tienda', 'cliente', 'clientes',
            'pedido', 'pedidos', 'precio', 'precios', 'margen', 'ganancia', 'ganancias',
        ];

        $words = collect(preg_split('/[^a-z0-9]+/', $normalize($query), -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->reject(fn (string $word): bool => mb_strlen($word) < 3 || in_array($word, $stopWords, true))
            ->unique()
            ->values();

        if ($words->isEmpty()) {
            return '';
        }

        $scores = [];

        foreach ($catalog as $row) {
            $name = $normalize($row['name']);
            $haystack = $name.' '.$normalize($row['collection'].' '.$row['category'].' '.$row['description']);
            $score = 0;

            foreach ($words as $word) {
                if (str_contains($haystack, $word)) {
                    $score += str_contains($name, $word) ? 3 : 1;
                }
            }

            if ($score > 0) {
                $scores[$row['sku']] = $score;
            }
        }

        if ($scores === []) {
            return '';
        }

        arsort($scores);

        $topSkus = array_slice(array_keys($scores), 0, 3);
        $collections = $catalog
            ->whereIn('sku', $topSkus)
            ->pluck('collection')
            ->reject(fn (string $collection): bool => $collection === 'Sin colección')
            ->unique()
            ->all();

        // Si el producto mencionado pertenece a una colección (por ejemplo
        // "Guerreros Z" -> Dragon Ball), incluimos sus compañeros para que
        // el asistente entienda la temática completa.
        return $catalog
            ->filter(fn (array $row): bool => in_array($row['sku'], $topSkus, true)
                || in_array($row['collection'], $collections, true))
            ->take($limit)
            ->map(fn (array $row): string => sprintf(
                '%s | %s | colección %s | %s | %s',
                $row['sku'],
                $row['name'],
                $row['collection'],
                $row['description'] !== '' ? Str::limit($row['description'], 240) : 'sin descripción',
                $row['url'],
            ))
            ->implode("\n");
    }
}
