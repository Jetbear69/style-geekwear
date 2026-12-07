<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Size;
use App\Services\MercadoPagoService;
use App\Services\OrderService;
use App\Services\Shop\CustomerCartService;
use App\Support\Coupon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CartController extends Controller
{
    /** Monto mínimo (subtotal − descuento) para que el envío sea gratuito. */
    private const FREE_SHIPPING_FROM = 120.0;

    public function __construct(
        private readonly CustomerCartService $customerCartService
    ) {}

    public function index(Request $request): View
    {
        $rawCart = Session::get('cart', []);
        $couponCode = strtoupper(trim((string) Session::get('cart_coupon', '')));

        $productIds = collect($rawCart)
            ->map(fn ($item) => (int) ($item['product_id'] ?? 0))
            ->filter()
            ->unique()
            ->values();

        $products = Product::whereIn('id', $productIds)
            ->with(['primaryImage', 'collection', 'variants.size'])
            ->get()
            ->keyBy('id');

        $items = [];
        $subtotal = 0.0;
        $cartChanged = false;

        foreach ($rawCart as $key => $item) {
            $product = $products->get((int) ($item['product_id'] ?? 0));
            if (! $product) {
                unset($rawCart[$key]);
                $cartChanged = true;

                continue;
            }

            $sizeId = $item['size_id'] ?? null;
            $sizeName = null;
            $maxStock = null;
            $minStock = null;
            if ($sizeId) {
                $variant = $product->variants->firstWhere('size_id', (int) $sizeId);
                $sizeName = $variant?->size?->name;
                if ($variant && ($variant->status ?? 'ACTIVE') === 'ACTIVE') {
                    $maxStock = max(0, (int) $variant->stock);
                    $minStock = max(0, (int) ($variant->minimum_stock ?? 0));
                }
            }

            if ($maxStock !== null && $maxStock <= 0) {
                unset($rawCart[$key]);
                $cartChanged = true;

                continue;
            }

            $originalQuantity = max(1, min(99, (int) ($item['quantity'] ?? 1)));
            $quantity = $originalQuantity;
            if ($maxStock !== null) {
                $quantity = min($quantity, max(1, $maxStock));
            }

            if ($quantity !== $originalQuantity) {
                $rawCart[$key]['quantity'] = $quantity;
                $cartChanged = true;
            }

            $price = (float) $product->price;
            $lineTotal = $price * $quantity;
            $subtotal += $lineTotal;

            $imagePath = $product->primary_image;

            $items[] = [
                'key' => $key,
                'product' => $product,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $price,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
                'image' => $imagePath ? asset('storage/'.$imagePath) : null,
                'collection' => $product->collection?->name ?? 'General',
                'size_id' => $sizeId,
                'size_name' => $sizeName,
                'max_stock' => $maxStock,
                'min_stock' => $minStock,
            ];
        }

        if ($cartChanged) {
            Session::put('cart', $rawCart);
        }

        $discount = 0.0;
        $couponChanged = false;
        $coupon = Coupon::find($couponCode);
        if ($coupon && Coupon::isActive($coupon) && $subtotal > 0) {
            $discount = round($subtotal * (Coupon::percent($coupon) / 100), 2);
            $couponCode = strtoupper((string) $coupon['code']);
        } elseif ($couponCode !== '') {
            if ($coupon !== null && Coupon::isExpired($coupon)) {
                Session::flash('coupon_error', 'El cupón '.$coupon['code'].' venció el '.Coupon::expirationLabel($coupon).'.');
            }
            $couponCode = '';
            Session::forget('cart_coupon');
            $couponChanged = true;
        }

        if ($cartChanged || $couponChanged) {
            $this->persistCartForCustomer();
        }

        $total = max(0, $subtotal - $discount);

        // Otros diseños: misma colección del primer item, si no hay carrito, destacados.
        $firstCollectionId = $items[0]['product']->collection_id ?? null;
        $excludedIds = collect($items)->map(fn ($row) => $row['product']->id)->all();
        $suggested = Product::query()
            ->whereNotIn('id', array_merge($excludedIds, [0]))
            ->when($firstCollectionId, fn ($q) => $q->where('collection_id', $firstCollectionId))
            ->with(['collection', 'primaryImage', 'variants.size'])
            ->inRandomOrder()
            ->limit(4)
            ->get();
        if ($suggested->isEmpty()) {
            $suggested = Product::query()
                ->whereNotIn('id', array_merge($excludedIds, [0]))
                ->with(['collection', 'primaryImage', 'variants.size'])
                ->inRandomOrder()
                ->limit(4)
                ->get();
        }

        return view('shop.cart.index', compact('items', 'subtotal', 'discount', 'total', 'couponCode', 'suggested'));
    }

    /**
     * Modelo visual del checkout (paso 2 del stepper).
     * Sin lógica de cobro todavía: reutiliza el resumen del carrito
     * (items, cupón STYLE10, subtotal, descuento) y deja el envío
     * pendiente de calibración con el panel administrativo.
     */
    public function checkout(): View|RedirectResponse
    {
        $summary = $this->cartSummary();

        // Aviso pendiente del último intento de compra (el carrito ya venía
        // ajustado y el resumen no puede volver a detectarlo).
        $pendingNotice = Session::pull('cart_stock_notice');
        if ($pendingNotice) {
            $summary['stockNotice'] = trim(($summary['stockNotice'] ?? '').' '.$pendingNotice);
        }

        $customer = auth('customer')->user();

        if (empty($summary['items'])) {
            // Si este cliente acaba de confirmar un pedido, volver al
            // checkout (botón atrás, recarga o enlace) debe mostrarle su
            // confirmación, no un carrito vacío.
            if ($customer && ($recentOrder = $this->recentlyCompletedOrder($customer))) {
                session(['last_order_id' => $recentOrder->id]);

                return redirect()->route('cart.received');
            }

            return redirect()->route('cart.index')->withErrors(['cart' => 'Tu carrito está vacío.']);
        }

        $shippingZones = $this->shippingZones();

        return view('shop.checkout.index', array_merge($summary, [
            'shippingZones' => $shippingZones,
            'customer' => $customer,
            'freeShippingFrom' => self::FREE_SHIPPING_FROM,
        ]));
    }

    /**
     * Confirmar pedido (paso 2 → 3): crea el pedido en la tabla orders
     * (origen WEB, pago PENDING esperando comprobante) y redirige a la
     * página de confirmación con el correlativo PED-XXXXX.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Inicia sesión o crea una cuenta para confirmar tu pedido.'], 401);
            }

            return redirect()->route('shop.account.login')
                ->withErrors(['login' => 'Inicia sesión o crea una cuenta para confirmar tu pedido.']);
        }

        // Serializa los intentos de checkout del mismo cliente. Así un doble
        // clic (dos POST simultáneos) no puede crear dos pedidos ni hacer que
        // el segundo muestre "carrito vacío" después del primero.
        $lock = Cache::lock('checkout:'.$customer->id, 30);

        try {
            $lock->block(10);
        } catch (LockTimeoutException) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Tu pedido se está procesando. Revisa «Mis pedidos» en unos segundos.',
                ], 409);
            }

            return redirect()->route('shop.account.orders')
                ->with('success', 'Tu pedido se está procesando. Revisa la lista en unos segundos.');
        }

        try {
            // Si otro intento acaba de crear el pedido (doble clic), reutilizar
            // ese pedido en vez de crear otro o mostrar el carrito vacío.
            if ($recentOrder = $this->orderCreatedSecondsAgo($customer, 30)) {
                session(['last_order_id' => $recentOrder->id]);

                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'order_id' => $recentOrder->id,
                        'order_number' => $recentOrder->order_number,
                        'redirect_url' => route('cart.received'),
                    ]);
                }

                return redirect()->route('cart.received');
            }

            return $this->storeCheckout($request, $customer);
        } finally {
            $lock->release();
        }
    }

    /**
     * Crea el pedido del checkout. Solo se ejecuta con el lock del cliente.
     */
    private function storeCheckout(Request $request, $customer): RedirectResponse|JsonResponse
    {
        $summary = $this->cartSummary();
        if (! empty($summary['stockNotice'])) {
            $message = $summary['stockNotice'].' Revisa el resumen y confirma nuevamente.';

            if ($request->wantsJson()) {
                return response()->json(['message' => $message], 422);
            }

            // Persistimos el aviso porque, al volver al checkout, el carrito
            // ya está ajustado y el resumen ya no puede reconstruirlo.
            Session::put('cart_stock_notice', $summary['stockNotice']);

            return redirect()->route('cart.checkout')->withInput()->withErrors([
                'checkout' => $message,
            ]);
        }

        if (empty($summary['items'])) {
            // Si el carrito se vació porque este mismo cliente acaba de
            // confirmar el pedido, un reenvío del formulario (doble clic,
            // recarga o "atrás") debe volver a la confirmación, no mostrar
            // "carrito vacío".
            if ($recentOrder = $this->recentlyCompletedOrder($customer)) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'order_id' => $recentOrder->id,
                        'order_number' => $recentOrder->order_number,
                        'redirect_url' => route('cart.received'),
                    ]);
                }

                return redirect()->route('cart.received');
            }

            if ($request->wantsJson()) {
                return response()->json(['message' => 'Tu carrito está vacío.'], 422);
            }

            return redirect()->route('cart.index')->withErrors(['cart' => 'Tu carrito está vacío.']);
        }

        $zones = $this->shippingZones();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'dni' => ['required', 'string', 'regex:/^\d{8}$/'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'shipping_zone' => ['required', 'string', Rule::in(array_column($zones, 'id'))],
            'payment' => ['required', 'string', Rule::in(['yape', 'plin', 'transfer', 'card'])],
        ]);

        $zone = collect($zones)->firstWhere('id', $validated['shipping_zone']);

        // Envío gratis desde S/ 120 (sobre subtotal − descuento).
        $payableSubtotal = (float) $summary['subtotal'] - (float) $summary['discount'];
        $shippingCost = $payableSubtotal >= self::FREE_SHIPPING_FROM ? 0.0 : (float) $zone['price'];

        // El destino depende del modelo de entrega de la zona elegida:
        // Express → punto fijo (centro comercial); Regular → agencia Shalom del cliente.
        if ($zone['delivery'] === 'point') {
            // Express: el cliente elige un punto fijo. Guardamos la dirección del
            // centro comercial y, en referencia, el nombre del mall.
            $destination = $request->validate([
                'ship_point' => ['required', 'integer', 'min:0', 'max:'.(count($zone['points']) - 1)],
            ]);
            $point = $zone['points'][$destination['ship_point']];
            $addressLine = $point['address'];
            $district = $point['district'];
            $reference = $point['name'];
        } else {
            // Regular: el cliente indica la agencia Shalom destino (dirección + distrito + nombre).
            $destination = $request->validate([
                'agency_address' => ['required', 'string', 'max:255'],
                'district' => ['required', 'string', 'max:120'],
                'reference' => ['required', 'string', 'max:255'],
            ]);
            $addressLine = $destination['agency_address'];
            $district = $destination['district'];
            $reference = $destination['reference'];
        }

        $items = collect($summary['items'])->map(fn (array $row) => [
            'product_id' => $row['product_id'],
            'quantity' => $row['quantity'],
            'unit_price' => $row['price'],
            'size' => $row['size_name'],
        ])->values()->all();

        try {
            $order = app(OrderService::class)->createOrder([
                'customer_id' => $customer->id,
                'origin' => 'WEB',
                'type' => 'Venta',
                'payment_method' => match ($validated['payment']) {
                    'yape' => 'Yape',
                    'plin' => 'Plin',
                    'transfer' => 'Transferencia',
                    'card' => 'CARD',
                },
                'payment_status' => 'PENDING',
                'shipping_type' => $zone['type'],
                'shipping_cost' => $shippingCost,
                'discount' => $summary['discount'],
                'phone' => $validated['phone'],
                'district' => $district,
                'address' => $addressLine,
                'note' => $reference,
                'items' => $items,
            ]);
        } catch (\Throwable $e) {
            report($e);

            $message = str_starts_with($e->getMessage(), 'Stock insuficiente')
                ? $e->getMessage().' Ajusta la cantidad e inténtalo de nuevo.'
                : 'No se pudo crear el pedido. Verifica tus datos e inténtalo de nuevo.';

            if ($request->wantsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('cart.checkout')->withInput()->withErrors([
                'checkout' => $message,
            ]);
        }

        session(['last_order_id' => $order->id]);

        if ($validated['payment'] === 'card') {
            try {
                $preference = app(MercadoPagoService::class)->createPreference($order);
            } catch (\Throwable $e) {
                report($e);

                try {
                    app(OrderService::class)->cancelOrder($order->id);
                } catch (\Throwable $cancelError) {
                    report($cancelError);
                }

                if ($request->wantsJson()) {
                    return response()->json(['message' => 'No pudimos iniciar el pago con Mercado Pago. Tu pedido no fue cobrado; inténtalo de nuevo.'], 422);
                }

                return redirect()->route('cart.checkout')->withInput()->withErrors([
                    'checkout' => 'No pudimos iniciar el pago con Mercado Pago. Tu pedido no fue cobrado; inténtalo de nuevo.',
                ]);
            }

            Session::forget('cart');
            Session::forget('cart_coupon');
            $this->clearPersistedCart();

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'init_point' => $preference['init_point'],
                    'status_url' => route('cart.mp.status', $order),
                    'result_url' => route('cart.mp.result', $order),
                ]);
            }

            return redirect()->away($preference['init_point']);
        }

        Session::forget('cart');
        Session::forget('cart_coupon');
        $this->clearPersistedCart();

        return redirect()->route('cart.received');
    }

    /**
     * Paso 3 del stepper: pedido recibido (mismo correlativo que ve el panel admin).
     */
    public function received(): View
    {
        $customer = auth('customer')->user();
        $orderId = session('last_order_id');

        $order = $orderId
            ? Order::with(['address', 'payments'])->where('customer_id', $customer->id)->find($orderId)
            : null;

        // Respaldo: si la sesión perdió last_order_id (recarga, otro
        // dispositivo o doble envío), mostrar el último pedido reciente
        // del cliente en lugar de un 404.
        if (! $order) {
            $order = Order::with(['address', 'payments'])
                ->where('customer_id', $customer->id)
                ->where('status', '!=', 'CANCEL')
                ->where('created_at', '>=', now()->subMinutes(30))
                ->latest('id')
                ->first();
        }

        abort_unless($order, 404);

        $items = DB::table('order_items as oi')
            ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
            ->leftJoin('sizes as s', 's.id', '=', 'oi.size_id')
            ->where('oi.order_id', $order->id)
            ->select(['oi.quantity', 'oi.unit_price', 'oi.subtotal', 'p.name as product_name', 's.name as size_name', 'oi.product_id'])
            ->get()
            ->map(function ($item) {
                $image = DB::table('product_images')
                    ->where('product_id', $item->product_id)
                    ->where('is_primary', 1)
                    ->value('image_path');
                $item->image_url = $image ? asset('storage/'.$image) : null;

                return $item;
            });

        return view('shop.checkout.received', [
            'order' => $order,
            'payment' => $order->payments->first(),
            'items' => $items,
        ]);
    }

    /**
     * Zonas de envío definidas por la tienda (pendiente de calibración
     * con el panel administrativo).
     */
    private function shippingZones(): array
    {
        return [
            [
                'id' => 'express_lima_norte',
                'type' => 'EXPRESS',
                'label' => 'Express',
                'sublabel' => 'Lima Norte',
                'price' => 17.00,
                'eta' => 'Horario de entregas de 10am a 13pm',
                'points_label' => 'Puntos de entrega',
                'points_summary' => 'Mall Plaza Comas - Real Plaza Pro - Mega Plaza Norte - Plaza Norte',
                'delivery' => 'point',
                'points' => [
                    ['name' => 'Mall Plaza Comas', 'address' => 'Av. Los Ángeles 602', 'district' => 'Comas'],
                    ['name' => 'Real Plaza Pro', 'address' => 'Av. Alfredo Mendiola Nro. 7042', 'district' => 'Comas'],
                    ['name' => 'Mega Plaza Norte', 'address' => 'Av. Alfredo Mendiola 3698', 'district' => 'Independencia'],
                    ['name' => 'Plaza Norte', 'address' => 'Av. Alfredo Mendiola 1400', 'district' => 'Independencia'],
                ],
            ],
            [
                'id' => 'express_lima_centrica',
                'type' => 'EXPRESS',
                'label' => 'Express',
                'sublabel' => 'Lima Céntrica',
                'price' => 17.00,
                'eta' => 'Horario de entregas de 15pm a 18pm',
                'points_label' => 'Puntos de entrega',
                'points_summary' => 'Metro Alfonso Ugarte - Plaza Vea Alfonso Ugarte - Real Plaza Centro Cívico',
                'delivery' => 'point',
                'points' => [
                    ['name' => 'Metro Alfonso Ugarte', 'address' => 'Av. Alfonso Ugarte', 'district' => 'Breña'],
                    ['name' => 'Plaza Vea Alfonso Ugarte', 'address' => 'Av. Alfonso Ugarte 1145', 'district' => 'Cercado de Lima'],
                    ['name' => 'Real Plaza Centro Cívico', 'address' => 'Av. Garcilaso de la Vega 1337', 'district' => 'Cercado de Lima'],
                ],
            ],
            [
                'id' => 'regular_lima',
                'type' => 'COURIER',
                'label' => 'Regular',
                'sublabel' => 'Lima',
                'price' => 15.00,
                'eta' => 'Entrega de 2 a 3 días hábiles',
                'points_label' => 'Puntos de entrega',
                'points_summary' => 'Agencias Shalom todos los distritos',
                'delivery' => 'agency',
                'points' => [],
            ],
            [
                'id' => 'regular_provincias',
                'type' => 'COURIER',
                'label' => 'Regular',
                'sublabel' => 'Provincias',
                'price' => 15.00,
                'eta' => 'Entrega de 3 a 7 días hábiles',
                'points_label' => 'Punto de entrega',
                'points_summary' => 'Agencias Shalom a nivel nacional',
                'delivery' => 'agency',
                'points' => [],
            ],
        ];
    }

    /**
     * Pedido confirmado hace poco por este cliente, usado para que un
     * reenvío del checkout no termine en "carrito vacío".
     */
    private function recentlyCompletedOrder($customer, int $minutes = 30): ?Order
    {
        $orderId = session('last_order_id');

        $query = Order::query()
            ->where('customer_id', $customer->id)
            ->where('status', '!=', 'CANCEL')
            ->where('created_at', '>=', now()->subMinutes($minutes));

        if ($orderId) {
            if ($order = (clone $query)->whereKey($orderId)->first()) {
                return $order;
            }

            return null;
        }

        // Sin last_order_id en sesión: usar el último pedido reciente para
        // que la confirmación siga siendo accesible.
        return $query->latest('id')->first();
    }

    /**
     * Pedido creado hace pocos segundos por este cliente. Sirve para
     * detectar un doble envío del checkout antes de crear otro pedido.
     */
    private function orderCreatedSecondsAgo($customer, int $seconds): ?Order
    {
        return Order::query()
            ->where('customer_id', $customer->id)
            ->where('status', '!=', 'CANCEL')
            ->where('created_at', '>=', now()->subSeconds($seconds))
            ->latest('id')
            ->first();
    }

    /**
     * Mantiene sincronizado el carrito guardado del cliente autenticado.
     * Los invitados no tienen registro; su carrito solo vive en sesión.
     */
    private function persistCartForCustomer(): void
    {
        $customer = Auth::guard('customer')->user();

        if ($customer instanceof Customer) {
            $this->customerCartService->saveFromSession($customer);
        }
    }

    /**
     * Elimina el carrito guardado cuando la compra ya se completó.
     */
    private function clearPersistedCart(): void
    {
        $customer = Auth::guard('customer')->user();

        if ($customer instanceof Customer) {
            $this->customerCartService->clear($customer);
        }
    }

    private function cartSummary(): array
    {
        $rawCart = Session::get('cart', []);
        $couponCode = strtoupper(trim((string) Session::get('cart_coupon', '')));

        $productIds = collect($rawCart)
            ->map(fn ($item) => (int) ($item['product_id'] ?? 0))
            ->filter()
            ->unique()
            ->values();

        $products = Product::whereIn('id', $productIds)
            ->with(['primaryImage', 'collection', 'variants.size'])
            ->get()
            ->keyBy('id');

        $items = [];
        $subtotal = 0.0;
        $cartChanged = false;
        $stockNotice = [];

        foreach ($rawCart as $key => $item) {
            $product = $products->get((int) ($item['product_id'] ?? 0));
            if (! $product) {
                unset($rawCart[$key]);
                $cartChanged = true;

                continue;
            }

            $sizeId = $item['size_id'] ?? null;
            $sizeName = null;
            $maxStock = null;
            if ($sizeId) {
                $variant = $product->variants->firstWhere('size_id', (int) $sizeId);
                $sizeName = $variant?->size?->name;
                if ($variant && ($variant->status ?? 'ACTIVE') === 'ACTIVE') {
                    $maxStock = max(0, (int) $variant->stock);
                }
            }

            if ($maxStock !== null && $maxStock <= 0) {
                unset($rawCart[$key]);
                $cartChanged = true;
                $stockNotice[] = "«{$product->name}» ya no tiene stock y lo quitamos del carrito.";

                continue;
            }

            $originalQuantity = max(1, min(99, (int) ($item['quantity'] ?? 1)));
            $quantity = $originalQuantity;
            if ($maxStock !== null) {
                $quantity = min($quantity, max(1, $maxStock));
            }

            if ($quantity !== $originalQuantity) {
                $rawCart[$key]['quantity'] = $quantity;
                $cartChanged = true;
                $stockNotice[] = "«{$product->name}» ahora tiene {$quantity} unidades disponibles; ajustamos la cantidad.";
            }

            $price = (float) $product->price;
            $lineTotal = $price * $quantity;
            $subtotal += $lineTotal;

            $imagePath = $product->primary_image;

            $items[] = [
                'key' => $key,
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => $price,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
                'image' => $imagePath ? asset('storage/'.$imagePath) : null,
                'size_name' => $sizeName,
            ];
        }

        if ($cartChanged) {
            Session::put('cart', $rawCart);
        }

        $discount = 0.0;
        $couponChanged = false;
        $coupon = Coupon::find($couponCode);
        if ($coupon && Coupon::isActive($coupon) && $subtotal > 0) {
            $discount = round($subtotal * (Coupon::percent($coupon) / 100), 2);
            $couponCode = strtoupper((string) $coupon['code']);
        } elseif ($couponCode !== '') {
            if ($coupon !== null && Coupon::isExpired($coupon)) {
                Session::flash('coupon_error', 'El cupón '.$coupon['code'].' venció el '.Coupon::expirationLabel($coupon).'.');
            }
            $couponCode = '';
            Session::forget('cart_coupon');
            $couponChanged = true;
        }

        if ($cartChanged || $couponChanged) {
            $this->persistCartForCustomer();
        }

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'couponCode' => $couponCode,
            'stockNotice' => $stockNotice ? implode(' ', $stockNotice) : null,
        ];
    }

    public function applyCoupon(Request $request)
    {
        $request->validate([
            'coupon' => ['nullable', 'string', 'max:20'],
        ]);

        $code = strtoupper(trim((string) $request->input('coupon', '')));

        if ($code === '') {
            Session::forget('cart_coupon');
            $this->persistCartForCustomer();

            return $request->ajax() || $request->wantsJson()
                ? response()->json(['success' => true, 'coupon' => null])
                : back();
        }

        $coupon = Coupon::find($code);

        if ($coupon === null) {
            return $request->ajax() || $request->wantsJson()
                ? response()->json(['success' => false, 'message' => 'Cupón no válido. Prueba con STYLE10.'], 422)
                : back()->withErrors(['coupon' => 'Cupón no válido. Prueba con STYLE10.']);
        }

        $code = strtoupper((string) $coupon['code']);

        if (Coupon::isExpired($coupon)) {
            $message = 'El cupón '.$code.' venció el '.Coupon::expirationLabel($coupon).'.';

            return $request->ajax() || $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : back()->withErrors(['coupon' => $message]);
        }

        Session::put('cart_coupon', $code);
        $this->persistCartForCustomer();

        return $request->ajax() || $request->wantsJson()
            ? response()->json(['success' => true, 'coupon' => $code])
            : back();
    }

    public function add(Request $request, $slug)
    {
        $request->validate([
            'size' => 'nullable|integer|exists:sizes,id',
            'quantity' => 'nullable|integer|min:1',
            'buy_now' => 'nullable|boolean',
        ]);

        $product = Product::where('slug', $slug)->firstOrFail();
        $sizeId = $request->input('size');
        $quantity = max(1, (int) $request->input('quantity', 1));

        $availableStock = null;
        if ($sizeId) {
            $variant = $product->variants()->where('size_id', $sizeId)->where('status', 'ACTIVE')->first();
            if (! $variant) {
                return $request->ajax() || $request->wantsJson()
                    ? response()->json(['success' => false, 'message' => 'La talla seleccionada no está disponible.'], 422)
                    : back()->withErrors(['size' => 'La talla seleccionada no está disponible.']);
            }
            $availableStock = max(0, (int) $variant->stock);
            if ($availableStock <= 0) {
                return $request->ajax() || $request->wantsJson()
                    ? response()->json(['success' => false, 'message' => 'La talla seleccionada no tiene stock.'], 422)
                    : back()->withErrors(['size' => 'La talla seleccionada no tiene stock.']);
            }
            $quantity = min($quantity, $availableStock);
        }

        $cart = Session::get('cart', []);
        $key = $product->id.'-'.($sizeId ?? 'null');

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] += $quantity;
        } else {
            $cart[$key] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => $product->price,
                'size_id' => $sizeId,
                'quantity' => $quantity,
                'image' => $product->primary_image,
            ];
        }

        if ($availableStock !== null && $cart[$key]['quantity'] > $availableStock) {
            $cart[$key]['quantity'] = $availableStock;
        }

        Session::put('cart', $cart);
        $this->persistCartForCustomer();

        if ($request->boolean('buy_now')) {
            return $request->ajax() || $request->wantsJson()
                ? response()->json(['success' => true, 'redirect' => route('cart.index'), 'key' => $key])
                : redirect()->route('cart.index');
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Producto agregado al carrito',
                'key' => $key,
            ]);
        }

        return back()->with('success', 'Producto agregado al carrito');
    }

    public function update(Request $request, $key)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1|max:99',
        ]);

        $cart = Session::get('cart', []);

        if (! isset($cart[$key])) {
            return response()->json([
                'success' => false,
                'message' => 'Producto no encontrado en el carrito',
            ], 404);
        }

        $quantity = (int) $request->input('quantity');
        $sizeId = isset($cart[$key]['size_id']) ? (int) $cart[$key]['size_id'] : null;
        $product = Product::with('variants')->find((int) ($cart[$key]['product_id'] ?? 0));

        if (! $product) {
            unset($cart[$key]);
            Session::put('cart', $cart);
            $this->persistCartForCustomer();

            return response()->json([
                'success' => false,
                'message' => 'El producto ya no está disponible y fue retirado del carrito.',
            ], 422);
        }

        if ($sizeId) {
            $variant = $product->variants->firstWhere('size_id', $sizeId);

            if (! $variant || ($variant->status ?? 'ACTIVE') !== 'ACTIVE' || (int) $variant->stock <= 0) {
                unset($cart[$key]);
                Session::put('cart', $cart);
                $this->persistCartForCustomer();

                return response()->json([
                    'success' => false,
                    'message' => 'La talla seleccionada ya no tiene stock y fue retirada del carrito.',
                ], 422);
            }

            $available = max(1, (int) $variant->stock);
            if ($quantity > $available) {
                $quantity = $available;
                Session::flash('cart_warning', "Solo hay {$available} unidades disponibles de «{$product->name}». Ajustamos la cantidad.");
            }
        }

        $cart[$key]['quantity'] = $quantity;
        Session::put('cart', $cart);
        $this->persistCartForCustomer();

        return response()->json([
            'success' => true,
            'quantity' => $quantity,
            'message' => 'Cantidad actualizada',
        ]);
    }

    public function remove(Request $request, $key)
    {
        $cart = Session::get('cart', []);

        if (! isset($cart[$key])) {
            return response()->json([
                'success' => false,
                'message' => 'Producto no encontrado en el carrito',
            ], 404);
        }

        unset($cart[$key]);
        Session::put('cart', $cart);
        $this->persistCartForCustomer();

        return response()->json([
            'success' => true,
            'message' => 'Producto eliminado del carrito',
        ]);
    }

    public function clear(Request $request)
    {
        Session::forget('cart');
        Session::forget('cart_coupon');
        $this->persistCartForCustomer();

        return response()->json([
            'success' => true,
            'message' => 'Carrito vaciado',
        ]);
    }

    public function data(Request $request)
    {
        $cart = Session::get('cart', []);
        $sizeIds = collect($cart)
            ->map(fn ($item) => isset($item['size_id']) ? (int) $item['size_id'] : null)
            ->filter()
            ->unique()
            ->values();
        $sizeNames = Size::whereIn('id', $sizeIds)->pluck('name', 'id');

        $products = Product::with('variants')
            ->whereIn('id', collect($cart)->pluck('product_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $items = collect($cart)->map(function ($item, $key) use ($sizeNames, $products) {
            $sizeId = isset($item['size_id']) ? (int) $item['size_id'] : null;
            $stock = null;
            $minimumStock = null;

            $product = $products->get((int) ($item['product_id'] ?? 0));
            if ($product && $sizeId) {
                $variant = $product->variants->firstWhere('size_id', $sizeId);
                if ($variant && ($variant->status ?? 'ACTIVE') === 'ACTIVE') {
                    $stock = max(0, (int) $variant->stock);
                    $minimumStock = max(0, (int) ($variant->minimum_stock ?? 0));
                }
            }

            return [
                'key' => $key,
                'name' => $item['name'],
                'price' => (float) $item['price'],
                'quantity' => (int) $item['quantity'],
                'image' => $item['image'] ? asset('storage/'.$item['image']) : null,
                'size_name' => $sizeId ? ($sizeNames->get($sizeId) ?? null) : null,
                'stock' => $stock,
                'minimum_stock' => $minimumStock,
            ];
        })->values()->all();

        $total = collect($cart)->reduce(function ($carry, $item) {
            return $carry + ((float) $item['price'] * (int) $item['quantity']);
        }, 0);

        return response()->json([
            'items' => $items,
            'total' => $total,
        ]);
    }
}
