<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\UpdateCustomerPasswordRequest;
use App\Http\Requests\Shop\UpdateCustomerProfileRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Shipment;
use App\Services\OrderService;
use App\Services\ReceiptService;
use App\Services\Shop\CustomerProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerAccountController extends Controller
{
    public function __construct(
        private readonly CustomerProfileService $profileService,
        private readonly OrderService $orderService,
        private readonly ReceiptService $receiptService
    ) {}

    private function customer()
    {
        return auth('customer')->user();
    }

    /** Vista principal: información + últimos 5 pedidos. */
    public function index(): View
    {
        $customer = $this->customer()->loadCount('orders');

        $recentOrders = Order::where('customer_id', $customer->id)
            ->with(['payments'])
            ->latest()
            ->take(5)
            ->get();

        return view('shop.account.dashboard', compact('customer', 'recentOrders'));
    }

    /** Historial completo paginado + filtro por estado. */
    public function orders(Request $request): View
    {
        $customer = $this->customer();

        // Whitelist silenciosa: un valor inválido en la URL se ignora
        // (no ensucia la experiencia con errores en filtros).
        $statuses = ['PREPARING', 'PROCESSING', 'PACKED', 'SHIPPING', 'SHIPPED', 'READY_FOR_PICKUP', 'DELIVERED', 'CANCEL', 'CANCELLED'];
        $status = in_array($request->input('status'), $statuses, true) ? $request->input('status') : null;
        $term = mb_substr(trim((string) $request->input('q')), 0, 50);

        $orders = Order::where('customer_id', $customer->id)
            ->with(['payments'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($term !== '', fn ($q) => $q->where('order_number', 'like', '%'.$term.'%'))
            ->latest()
            ->paginate(8)
            ->withQueryString();

        $hasFilters = $status !== null || $term !== '';

        return view('shop.account.orders', compact('customer', 'orders', 'hasFilters'));
    }

    /** Detalle JSON del pedido (solo del cliente autenticado). */
    public function orderDetail(int $id): JsonResponse
    {
        $customerId = $this->customer()->id;

        $order = Order::where('customer_id', $customerId)
            ->with(['address', 'shipment', 'payments'])
            ->find($id);

        if (! $order) {
            return response()->json(['success' => false, 'message' => 'Pedido no encontrado.'], 404);
        }

        $items = DB::table('order_items as oi')
            ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
            ->leftJoin('sizes as s', 's.id', '=', 'oi.size_id')
            ->where('oi.order_id', $order->id)
            ->select(['oi.product_id', 'oi.quantity', 'oi.unit_price', 'oi.subtotal', 'p.name as product_name', 'p.sku as product_sku', 's.name as size_name'])
            ->get()
            ->map(function ($item) {
                $image = DB::table('product_images')
                    ->where('product_id', $item->product_id)
                    ->where('is_primary', 1)
                    ->value('image_path');
                $item->image_url = $image ? '/storage/'.$image : null;

                return $item;
            });

        $payment = $order->payments->first();
        $shipment = $order->shipment;

        return response()->json([
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status,
            'status_label' => $order->status_label,
            'created_at' => $order->created_at?->format('d/m/Y h:i A'),
            'subtotal' => (float) $order->subtotal,
            'shipping_cost' => (float) $order->shipping_cost,
            'shipping_type_label' => $order->shipping_type_label,
            'total' => (float) $order->total,
            'notes' => $order->notes,
            'can_cancel' => $order->canBeCancelledByCustomer(),
            'cancel_hint' => $order->canBeCancelledByCustomer() ? null : $this->cancelHint($order->status, $order->shipping_type, $order->payment_status),
            'can_retry' => $payment
                && $payment->provider === 'MERCADOPAGO'
                && in_array($payment->payment_status, ['PENDING', 'REJECTED'], true)
                && ! in_array($order->status, ['CANCEL', 'CANCELLED'], true),
            'retry_url' => route('cart.mp.retry', $order),
            'items' => $items,
            'address' => $order->address ? [
                'recipient_name' => $order->address->recipient_name,
                'phone' => $order->address->phone,
                'address_line' => $order->address->address_line,
                'district' => $order->address->district,
                'reference' => $order->address->reference,
            ] : null,
            'payment' => $payment ? [
                'method_label' => $payment->payment_method_label,
                'method_icon_url' => $payment->payment_method_icon_url,
                'status_label' => $payment->payment_status_label,
                'status_color' => $payment->payment_status_color,
                'paid_at' => $payment->paid_at?->format('d/m/Y h:i A'),
                'amount' => (float) $payment->amount,
            ] : null,
            'shipment' => $shipment ? [
                'courier_name' => $shipment->courier_name,
                'carrier_tracking' => $shipment->carrier_tracking,
                'shipped_at' => $shipment->shipped_at?->format('d/m/Y h:i A'),
                'ready_for_pickup_at' => $shipment->ready_for_pickup_at?->format('d/m/Y h:i A'),
                'delivered_at' => $shipment->delivered_at?->format('d/m/Y h:i A'),
                'estimated_delivery' => $shipment->estimated_delivery?->format('d/m/Y'),
            ] : null,
            // Timeline con fechas reales; null = pendiente (sin inventar).
            'timeline' => $this->buildTimeline($order, $shipment, $payment),
            'cancelled' => in_array($order->status, ['CANCEL', 'CANCELLED'], true),
        ]);
    }

    /** Cancelación con reglas del negocio (servidor, no solo UI). */
    public function receipt(int $payment)
    {
        $customerId = $this->customer()->id;

        $payment = Payment::whereHas('order', function ($query) use ($customerId) {
            $query->where('customer_id', $customerId);
        })->find($payment);

        if (! $payment || $payment->payment_status !== 'APPROVED') {
            abort(404);
        }

        $content = $this->receiptService->generate($payment);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="comprobante_'.$payment->order->order_number.'.pdf"',
        ]);
    }

    public function cancelOrder(int $id): JsonResponse
    {
        $customerId = $this->customer()->id;

        $order = Order::where('customer_id', $customerId)->find($id);

        if (! $order) {
            return response()->json(['success' => false, 'message' => 'Pedido no encontrado.'], 404);
        }

        if ($order->payment_status === 'PAID') {
            return response()->json(['success' => false, 'message' => 'Este pedido ya está pagado. Para cancelarlo, escríbenos por WhatsApp y coordinamos la devolución.'], 422);
        }

        // Reglas reales: solo PREPARING/PACKED; COURIER en SHIPPING y DELIVERED bloquean.
        if (in_array($order->status, ['DELIVERED', 'CANCEL', 'CANCELLED'], true)) {
            return response()->json(['success' => false, 'message' => 'Este pedido ya no se puede cancelar.'], 422);
        }

        if ($order->status === 'SHIPPING') {
            $shipment = $order->shipment;
            if ($shipment && strtoupper((string) $order->shipping_type) === 'COURIER') {
                return response()->json(['success' => false, 'message' => 'El pedido ya está en tránsito con el courier y no se puede cancelar.'], 422);
            }
            if ($shipment) {
                return response()->json(['success' => false, 'message' => 'El pedido ya fue entregado al courier. Contáctanos por WhatsApp.'], 422);
            }
        }

        if (! in_array($order->status, ['PREPARING', 'PACKED'], true)) {
            return response()->json(['success' => false, 'message' => 'Este pedido ya no se puede cancelar.'], 422);
        }

        try {
            $this->orderService->cancelOrder($order->id);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $order->shipment()->update(['shipment_status' => 'CANCEL']);

        return response()->json(['success' => true, 'message' => 'Pedido cancelado. Si ya pagaste, coordinamos la devolución por WhatsApp.']);
    }

    private function cancelHint(string $status, ?string $shippingType, ?string $paymentStatus = null): ?string
    {
        if (in_array($status, ['CANCEL', 'CANCELLED'], true)) {
            return 'Pedido cancelado.';
        }
        if ($status === 'DELIVERED') {
            return 'Pedido entregado: ya no admite cancelación.';
        }
        if ($status === 'SHIPPING' && strtoupper((string) $shippingType) === 'COURIER') {
            return 'En tránsito con el courier: no admite cancelación.';
        }
        if ($status === 'SHIPPING') {
            return 'En tránsito: contáctanos por WhatsApp.';
        }
        if ($paymentStatus === 'PAID') {
            return 'Este pedido ya está pagado. Para cancelarlo, escríbenos por WhatsApp y coordinamos la devolución.';
        }

        return 'Contáctanos por WhatsApp para cancelar este pedido.';
    }

    /**
     * Timeline del pedido. El paso "Listo para recojo" solo existe para
     * envíos COURIER; express va directo de reparto a entregado.
     */
    private function buildTimeline(Order $order, ?Shipment $shipment, ?Payment $payment): array
    {
        $isCourier = strtoupper((string) $order->shipping_type) === 'COURIER';
        $packed = in_array($order->status, ['PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED'], true);
        $shippedAt = $shipment?->shipped_at;

        $timeline = [
            ['label' => 'Pedido recibido', 'date' => $order->created_at?->format('d/m/Y h:i A'), 'done' => true],
            ['label' => 'Pago confirmado', 'date' => $payment?->paid_at?->format('d/m/Y h:i A'), 'done' => (bool) $payment?->paid_at],
            [
                'label' => $packed ? 'Empaquetado' : 'En preparación',
                'date' => $packed ? $order->updated_at?->format('d/m/Y h:i A') : null,
                'done' => $packed,
            ],
            [
                'label' => $isCourier ? 'Entregado al courier' : 'En camino',
                'date' => $shippedAt?->format('d/m/Y h:i A'),
                'done' => (bool) $shippedAt,
            ],
        ];

        if ($isCourier) {
            $readyAt = $shipment?->ready_for_pickup_at;

            $timeline[] = [
                'label' => 'Listo para recojo en agencia',
                'date' => $readyAt?->format('d/m/Y h:i A'),
                'done' => $readyAt !== null || in_array($order->status, ['READY_FOR_PICKUP', 'DELIVERED'], true),
            ];
        }

        $timeline[] = [
            'label' => 'Entregado al cliente',
            'date' => $shipment?->delivered_at?->format('d/m/Y h:i A'),
            'done' => (bool) $shipment?->delivered_at,
        ];

        return $timeline;
    }

    /** Recién vistos y favoritos se leen del navegador (localStorage). */
    public function recentlyViewed(): View
    {
        return view('shop.account.recently-viewed', ['customer' => $this->customer()]);
    }

    public function favorites(): View
    {
        return view('shop.account.favorites', ['customer' => $this->customer()]);
    }

    /** Configuración: datos + avatar + contraseña. */
    public function settings(): View
    {
        return view('shop.account.settings', ['customer' => $this->customer()]);
    }

    public function updateProfile(UpdateCustomerProfileRequest $request): RedirectResponse
    {
        $customer = $this->customer();
        $validated = $request->validated();

        if ($request->hasFile('profile_photo')) {
            $this->profileService->storeAvatar($customer, $request->file('profile_photo'));
        } elseif ($request->boolean('remove_photo') && $customer->profile_photo) {
            $this->profileService->deleteAvatar($customer);
        }

        $this->profileService->updateProfile($customer, $validated);

        return back()->with('status', 'Información actualizada correctamente.');
    }

    public function updatePassword(UpdateCustomerPasswordRequest $request): RedirectResponse
    {
        $customer = $this->customer();
        $isFirstPassword = $customer->password_set_at === null;

        $customer->update([
            'password' => $request->input('password'),
            'password_set_at' => now(),
        ]);

        return back()->with('status', $isFirstPassword
            ? 'Contraseña creada correctamente. Ya puedes ingresar con tu correo.'
            : 'Contraseña actualizada correctamente.');
    }
}
