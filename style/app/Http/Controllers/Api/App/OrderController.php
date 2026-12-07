<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:PREPARING,PACKED,SHIPPING,READY_FOR_PICKUP,DELIVERED,CANCEL'],
            'payment_status' => ['nullable', 'in:PENDING,PAID,REFUNDED'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $query = Order::with('customer')->withCount('items')->latest();

        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }

        if (! empty($data['payment_status'])) {
            $query->where('payment_status', $data['payment_status']);
        }

        if (! empty($data['search'])) {
            $search = trim($data['search']);
            $query->where(function (Builder $inner) use ($search) {
                $inner->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function (Builder $customer) use ($search) {
                        $customer->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('dni', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query->paginate($data['per_page'] ?? 15)
            ->through(fn (Order $order) => $this->summaryPayload($order));

        $counts = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
            'status_counts' => [
                'all' => (int) $counts->sum(),
                'preparing' => (int) ($counts['PREPARING'] ?? 0),
                'packed' => (int) ($counts['PACKED'] ?? 0),
                'shipping' => (int) ($counts['SHIPPING'] ?? 0),
                'ready_for_pickup' => (int) ($counts['READY_FOR_PICKUP'] ?? 0),
                'delivered' => (int) ($counts['DELIVERED'] ?? 0),
                'cancelled' => (int) ($counts['CANCEL'] ?? 0),
            ],
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['customer', 'address', 'shipment']);

        $items = DB::table('order_items as oi')
            ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
            ->leftJoin('sizes as s', 's.id', '=', 'oi.size_id')
            ->leftJoin('product_images as pi', function ($join) {
                $join->on('pi.product_id', '=', 'p.id')->where('pi.is_primary', 1);
            })
            ->where('oi.order_id', $order->id)
            ->select([
                'oi.id',
                'oi.product_id',
                'oi.quantity',
                'oi.unit_price',
                'oi.subtotal',
                'p.name as product_name',
                'p.sku',
                's.name as size_name',
                'pi.image_path',
            ])
            ->get()
            ->map(fn ($item) => [
                'id' => (int) $item->id,
                'product_id' => (int) $item->product_id,
                'name' => $item->product_name ?? 'Producto',
                'sku' => $item->sku,
                'size' => $item->size_name,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'subtotal' => (float) $item->subtotal,
                'image_path' => $item->image_path,
            ]);

        $payment = DB::table('payments')
            ->where('order_id', $order->id)
            ->latest('id')
            ->first();

        $order->setAttribute('items_count', $items->count());

        return response()->json([
            'order' => [
                ...$this->summaryPayload($order),
                'subtotal' => (float) $order->subtotal,
                'discount' => (float) $order->discount,
                'shipping_cost' => (float) $order->shipping_cost,
                'shipping_type' => $order->shipping_type,
                'shipping_type_label' => $order->shipping_type_label,
                'notes' => $order->notes,
                'customer' => [
                    'id' => $order->customer?->id,
                    'name' => $order->customer?->full_name,
                    'dni' => $order->customer?->dni,
                    'phone' => $order->customer?->phone,
                    'email' => $order->customer?->email,
                ],
                'address' => $order->address ? [
                    'recipient_name' => $order->address->recipient_name,
                    'phone' => $order->address->phone,
                    'district' => $order->address->district,
                    'address_line' => $order->address->address_line,
                    'reference' => $order->address->reference,
                ] : null,
                'items' => $items,
                'payment' => $payment ? [
                    'id' => (int) $payment->id,
                    'status' => $payment->payment_status,
                    'method' => $payment->payment_method,
                    'amount' => (float) $payment->amount,
                    'paid_at' => $payment->paid_at,
                ] : null,
                'shipment' => $order->shipment ? $this->shipmentPayload($order->shipment) : null,
                'actions' => $this->actions($order),
            ],
        ]);
    }

    public function pack(Order $order): JsonResponse
    {
        try {
            $this->orders->packOrder($order->id);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Pedido empaquetado.',
            'order' => $this->summaryPayload($order->fresh('customer')),
        ]);
    }

    public function cancel(Order $order): JsonResponse
    {
        try {
            $this->orders->cancelOrder($order->id);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Pedido cancelado y stock restaurado.',
            'order' => $this->summaryPayload($order->fresh('customer')),
        ]);
    }

    private function summaryPayload(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'customer' => $order->customer?->full_name ?? 'Cliente',
            'total' => (float) $order->total,
            'status' => $order->status,
            'status_label' => $order->status_label,
            'payment_status' => $order->payment_status,
            'payment_status_label' => $order->payment_status_label,
            'payment_method' => $order->payment_method,
            'origin' => $order->origin,
            'type' => $order->type,
            'items_count' => (int) ($order->items_count ?? 0),
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }

    private function actions(Order $order): array
    {
        $canCancel = in_array($order->status, ['PREPARING', 'PACKED', 'SHIPPING'], true)
            && ! ($order->status === 'SHIPPING' && strtoupper((string) $order->shipping_type) === 'COURIER');

        return [
            'can_pack' => $order->status === 'PREPARING' && $order->payment_status !== 'PENDING',
            'can_cancel' => $canCancel,
        ];
    }

    private function shipmentPayload($shipment): array
    {
        return [
            'id' => $shipment->id,
            'tracking_code' => $shipment->tracking_code,
            'carrier_tracking' => $shipment->carrier_tracking,
            'courier_name' => $shipment->courier_name,
            'delivery_person' => $shipment->delivery_person,
            'vehicle' => $shipment->vehicle,
            'status' => $shipment->shipment_status,
            'status_label' => $shipment->status_label,
            'shipped_at' => $shipment->shipped_at?->toIso8601String(),
            'delivered_at' => $shipment->delivered_at?->toIso8601String(),
            'estimated_delivery' => $shipment->estimated_delivery?->toDateString(),
        ];
    }
}
