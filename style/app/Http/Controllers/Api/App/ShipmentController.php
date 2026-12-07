<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipments) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:PREPARING,PACKED,SHIPPING,READY_FOR_PICKUP,DELIVERED,CANCEL'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $query = Shipment::with(['order.customer', 'order.address'])->latest();

        if (! empty($data['status'])) {
            $query->where('shipment_status', $data['status']);
        }

        if (! empty($data['search'])) {
            $search = trim($data['search']);
            $query->where(function ($inner) use ($search) {
                $inner->where('tracking_code', 'like', "%{$search}%")
                    ->orWhere('carrier_tracking', 'like', "%{$search}%")
                    ->orWhereHas('order', fn ($order) => $order->where('order_number', 'like', "%{$search}%"))
                    ->orWhereHas('order.customer', function ($customer) use ($search) {
                        $customer->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('dni', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $shipments = $query->paginate($data['per_page'] ?? 15)
            ->through(fn (Shipment $shipment) => $this->payload($shipment));

        $counts = Shipment::query()
            ->selectRaw('shipment_status, COUNT(*) as total')
            ->groupBy('shipment_status')
            ->pluck('total', 'shipment_status');

        return response()->json([
            'data' => $shipments->items(),
            'meta' => [
                'current_page' => $shipments->currentPage(),
                'last_page' => $shipments->lastPage(),
                'per_page' => $shipments->perPage(),
                'total' => $shipments->total(),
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

    public function update(Request $request, Shipment $shipment): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:PREPARING,PACKED,SHIPPING,READY_FOR_PICKUP,DELIVERED,CANCEL'],
        ]);

        try {
            $shipment = $this->shipments->updateStatus($shipment->id, $data['status']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Envío actualizado.',
            'shipment' => $this->payload($shipment->load(['order.customer', 'order.address'])),
        ]);
    }

    private function payload(Shipment $shipment): array
    {
        $order = $shipment->order;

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
            'order' => [
                'id' => $order?->id,
                'order_number' => $order?->order_number,
                'total' => (float) ($order?->total ?? 0),
                'shipping_type' => $order?->shipping_type,
                'shipping_type_label' => $order?->shipping_type_label,
                'customer' => $order?->customer?->full_name ?? 'Cliente',
                'phone' => $order?->address?->phone ?? $order?->customer?->phone,
                'district' => $order?->address?->district,
                'address_line' => $order?->address?->address_line,
                'reference' => $order?->address?->reference,
            ],
        ];
    }
}
