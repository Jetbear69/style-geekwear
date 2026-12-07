<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StoreShipmentRequest;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService
    ) {}

    /**
     * Datos del pedido para precargar el modal de crear envío.
     */
    public function create(int $orderId): JsonResponse
    {
        $order = Order::with(['customer', 'address'])->find($orderId);

        if (! $order) {
            return response()->json(['success' => false, 'message' => 'Pedido no encontrado.'], 404);
        }

        if ($order->status === 'CANCEL') {
            return response()->json(['success' => false, 'message' => 'El pedido está cancelado.'], 422);
        }

        if ($order->payment_status === 'PENDING') {
            return response()->json(['success' => false, 'message' => 'El pago del pedido aún está pendiente. Confírmalo en la sección Pagos antes de registrar el envío.', 'code' => 'PAYMENT_PENDING'], 422);
        }

        if ($order->status !== 'PACKED') {
            return response()->json(['success' => false, 'message' => 'Este pedido aún no está empaquetado.', 'code' => 'NOT_PACKED'], 422);
        }

        if (Shipment::where('order_id', $orderId)->exists()) {
            return response()->json(['success' => false, 'message' => 'Este pedido ya tiene un envío registrado.'], 422);
        }

        $items = \Illuminate\Support\Facades\DB::table('order_items as oi')
            ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
            ->leftJoin('sizes as s', 's.id', '=', 'oi.size_id')
            ->where('oi.order_id', $order->id)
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
                $item->image_url = $image ? '/storage/'.$image : null;

                return $item;
            });

        return response()->json([
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'status_color' => $order->status_color,
                'shipping_type' => $order->shipping_type,
                'shipping_type_label' => $order->shipping_type_label,
                'shipping_cost' => (float) $order->shipping_cost,
                'customer_name' => $order->customer?->full_name ?? '-',
                'customer_phone' => $order->customer?->phone ?? '-',
                'address_line' => $order->address?->address_line ?? '-',
                'district' => $order->address?->district ?? '-',
                'notes' => $order->notes,
                'items' => $items,
            ],
        ]);
    }

    /**
     * Crear el envío y pasar el pedido a SHIPPING.
     */
    public function store(StoreShipmentRequest $request, int $orderId): JsonResponse
    {
        try {
            $shipment = $this->shipmentService->createShipment($orderId, $request->validated());

            return response()->json([
                'success' => true,
                'message' => 'El envío fue registrado correctamente',
                'shipment' => $this->shipmentService->detailPayload($shipment),
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Detalle del envío por pedido (para el modal de seguimiento).
     */
    public function showByOrder(int $orderId): JsonResponse
    {
        $shipment = Shipment::where('order_id', $orderId)->first();

        if (! $shipment) {
            return response()->json(['success' => false, 'message' => 'Este pedido aún no tiene envío registrado.'], 404);
        }

        return response()->json($this->shipmentService->detailPayload($shipment));
    }

    /**
     * Detalle del envío por id.
     */
    public function show(int $id): JsonResponse
    {
        $shipment = Shipment::find($id);

        if (! $shipment) {
            return response()->json(['success' => false, 'message' => 'Envío no encontrado.'], 404);
        }

        return response()->json($this->shipmentService->detailPayload($shipment));
    }

    /**
     * Marca el pedido courier como listo para recojo y devuelve el enlace
     * de WhatsApp con el aviso para el cliente.
     */
    public function readyForPickup(int $orderId): JsonResponse
    {
        try {
            $shipment = $this->shipmentService->markReadyForPickup($orderId);
            $payload = $this->shipmentService->detailPayload($shipment);

            return response()->json([
                'success' => true,
                'message' => 'Pedido marcado como Listo para recojo.',
                'shipment' => $payload,
                'whatsapp_url' => $payload['whatsapp_url'] ?? null,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Cambio manual de estado del envío (espejado en el pedido).
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'string', 'max:20'],
        ], [
            'status.required' => 'El estado es obligatorio.',
        ]);

        try {
            $shipment = $this->shipmentService->updateStatus($id, $request->string('status')->toString());

            return response()->json([
                'success' => true,
                'message' => "Envío actualizado a {$shipment->status_label}.",
                'shipment' => $this->shipmentService->detailPayload($shipment),
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
