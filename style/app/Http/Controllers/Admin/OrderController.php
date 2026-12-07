<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StoreOrderRequest;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function index(Request $request): View|JsonResponse|Response
    {
        $filters = $this->orderService->extractFilters($request);
        $hasActiveFilters = $this->orderService->hasActiveFilters($filters);

        $ordersPaginator = $this->orderService->buildQuery($filters)
            ->paginate(12)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->view('orders._table', compact('ordersPaginator', 'hasActiveFilters'));
        }

        return view('orders.index', compact('ordersPaginator', 'hasActiveFilters'));
    }

    public function nextNumber(): JsonResponse
    {
        return response()->json([
            'order_number' => $this->orderService->nextOrderNumber(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->orderService->extractFilters($request);
        $summary = $this->orderService->buildExportSummary($filters);

        $orders = $this->orderService->buildQuery($filters)->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="pedidos_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($orders, $summary) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            if (! empty($summary)) {
                fputcsv($handle, ['Filtros aplicados'], ';');
                foreach ($summary as $item) {
                    fputcsv($handle, $item, ';');
                }
                fputcsv($handle, [''], ';');
            }

            fputcsv($handle, ['N° Pedido', 'Cliente', 'DNI', 'Teléfono', 'Origen', 'Tipo', 'Total', 'Estado', 'Fecha del pedido'], ';');
            foreach ($orders as $order) {
                $customer = $order->customer;
                fputcsv($handle, [
                    $order->order_number,
                    $customer?->full_name ?? '-',
                    $customer?->dni ?? '-',
                    $customer?->phone ?? '-',
                    $order->origin === 'WEB' ? 'Web' : 'Manual',
                    $order->type ?? '-',
                    $order->total,
                    $order->status_label ?? $order->status,
                    $order->created_at?->format('d/m/Y h:i A') ?? '-',
                ], ';');
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->createOrder($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Pedido creado exitosamente',
            'order' => $order,
        ]);
    }

    /**
     * Detalle del pedido con cliente, dirección, items y pago.
     */
    public function show(int $id): JsonResponse
    {
        $order = \App\Models\Order::with(['customer', 'address'])->find($id);

        if (! $order) {
            abort(404);
        }

        $items = \Illuminate\Support\Facades\DB::table('order_items as oi')
            ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
            ->leftJoin('sizes as s', 's.id', '=', 'oi.size_id')
            ->where('oi.order_id', $id)
            ->select([
                'oi.product_id',
                'oi.quantity',
                'oi.unit_price',
                'oi.subtotal',
                'p.name as product_name',
                'p.sku as product_sku',
                's.name as size_name',
            ])
            ->get()
            ->map(function ($item) {
                $image = \Illuminate\Support\Facades\DB::table('product_images')
                    ->where('product_id', $item->product_id)
                    ->where('is_primary', 1)
                    ->value('image_path');
                $item->image_url = $image ? '/storage/' . $image : null;
                return $item;
            });

        $payment = \App\Models\Payment::where('order_id', $id)->first();
        $shipment = \App\Models\Shipment::where('order_id', $id)->first();

        $firstProductId = $items->first()?->product_id;
        $primaryImage = $firstProductId
            ? \Illuminate\Support\Facades\DB::table('product_images')
                ->where('product_id', $firstProductId)
                ->where('is_primary', 1)
                ->value('image_path')
            : null;

        return response()->json([
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status,
            'status_label' => $order->status_label,
            'status_color' => $order->status_color,
            'payment_status' => $order->payment_status,
            'payment_status_label' => $order->payment_status_label,
            'payment_status_color' => $order->payment_status_color,
            'payment_is_pending' => $order->isPaymentPending(),
            'origin' => $order->origin === 'WEB' ? 'Web' : 'Manual',
            'type' => $order->type,
            'subtotal' => (float) $order->subtotal,
            'shipping_cost' => (float) $order->shipping_cost,
            'shipping_type' => $order->shipping_type,
            'shipping_type_label' => $order->shipping_type_label,
            'total' => (float) $order->total,
            'has_shipment' => (bool) $shipment,
            'shipment' => $shipment ? [
                'id' => $shipment->id,
                'status' => $shipment->shipment_status,
                'status_label' => $shipment->status_label,
            ] : null,
            'whatsapp_url' => app(\App\Services\WhatsAppService::class)->pickupUrl($order),
            'notes' => $order->notes,
            'created_at' => $order->created_at?->format('d/m/Y h:i A'),
            'customer' => [
                'full_name' => $order->customer?->full_name ?? '-',
                'dni' => $order->customer?->dni ?? '-',
                'phone' => $order->customer?->phone ?? '-',
                'email' => $order->customer?->email ?? '-',
            ],
            'address' => [
                'address_line' => $order->address?->address_line ?? '-',
                'district' => $order->address?->district ?? '-',
                'reference' => $order->address?->reference,
            ],
            'items' => $items,
            'primary_image' => $primaryImage ? '/storage/' . $primaryImage : null,
            'payment' => $payment ? [
                'method_label' => $payment->payment_method_label,
                'method_icon_url' => $payment->payment_method_icon_url,
                'transaction_code' => $payment->transaction_code,
                'status_label' => $payment->payment_status_label,
                'status_color' => $payment->payment_status_color,
                'paid_at' => $payment->paid_at?->format('d/m/Y h:i A'),
                'amount' => (float) $payment->amount,
            ] : null,
        ]);
    }

    /**
     * Marcar un pedido como Empaquetado.
     */
    public function pack(int $id): JsonResponse
    {
        try {
            $order = $this->orderService->packOrder($id);

            return response()->json([
                'success' => true,
                'message' => "Pedido {$order->order_number} marcado como Empaquetado.",
                'order' => [
                    'id' => $order->id,
                    'status' => $order->status,
                    'status_label' => $order->status_label,
                    'status_color' => $order->status_color,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Cancel an order and restore its inventory stock.
     */
    public function cancel(int $id): JsonResponse
    {
        try {
            $order = $this->orderService->cancelOrder($id);

            return response()->json([
                'success' => true,
                'message' => 'El pedido fue cancelado correctamente',
                'order' => $order,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
