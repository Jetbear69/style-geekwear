<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    /**
     * Estados permitidos para transición manual del envío/pedido.
     */
    public function allowedStatuses(): array
    {
        return ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED', 'CANCEL'];
    }

    public function normalizeStatus(?string $value): ?string
    {
        return match (strtoupper((string) $value)) {
            'EN PREPARACIÓN', 'PREPARING' => 'PREPARING',
            'EMPAQUETADO', 'PACKED' => 'PACKED',
            'ENVIADO', 'SHIPPING' => 'SHIPPING',
            'LISTO PARA RECOJO', 'READY_FOR_PICKUP' => 'READY_FOR_PICKUP',
            'ENTREGADO', 'DELIVERED' => 'DELIVERED',
            'CANCELADO', 'CANCEL' => 'CANCEL',
            default => null,
        };
    }

    /**
     * Marca el envío de un pedido courier como disponible para recojo en la
     * agencia. Solo aplica a envíos ya enviados (SHIPPING).
     */
    public function markReadyForPickup(int $orderId): Shipment
    {
        $shipment = Shipment::where('order_id', $orderId)->first();

        if (! $shipment) {
            throw new \Exception('Este pedido aún no tiene un envío registrado.');
        }

        $order = $shipment->order;

        if (! $order || strtoupper((string) $order->shipping_type) !== 'COURIER') {
            throw new \Exception('El estado "Listo para recojo" solo aplica a envíos por courier.');
        }

        if ($shipment->shipment_status !== 'SHIPPING') {
            throw new \Exception('Solo un envío Enviado puede marcarse como Listo para recojo.');
        }

        return $this->updateStatus($shipment->id, 'READY_FOR_PICKUP');
    }

    /**
     * Crear el envío de un pedido.
     *
     * Reglas:
     * - El pedido debe existir y estar en PACKED (marcado como Empaquetado
     *   desde el botón del modal Detalles del pedido).
     * - Solo un envío por pedido (uk_shipment_order).
     * - Al crear, pedido y envío pasan a SHIPPING.
     */
    public function createShipment(int $orderId, array $data): Shipment
    {
        return DB::transaction(function () use ($orderId, $data) {
            $order = Order::lockForUpdate()->find($orderId);

            if (! $order) {
                throw new \Exception('Pedido no encontrado.');
            }

            if ($order->status === 'CANCEL') {
                throw new \Exception("El pedido {$order->order_number} está cancelado.");
            }

            if ($order->payment_status === 'PENDING') {
                throw new \Exception("El pago del pedido {$order->order_number} aún está pendiente. Confírmalo en la sección Pagos antes de registrar el envío.");
            }

            if ($order->status !== 'PACKED') {
                throw new \Exception('Para registrar el envío el pedido primero debe ser marcado como Empaquetado en el modal de Detalles del pedido.');
            }

            if (Shipment::where('order_id', $orderId)->exists()) {
                throw new \Exception('Este pedido ya tiene un envío registrado.');
            }

            $fields = $this->fieldsForShippingType($order, $data);

            $shipment = Shipment::create([
                'order_id' => $orderId,
                'tracking_code' => Shipment::nextTrackingCode(),
                'carrier_tracking' => $fields['carrier_tracking'],
                'courier_name' => $fields['courier_name'],
                'delivery_person' => $fields['delivery_person'],
                'vehicle' => $fields['vehicle'],
                'shipped_at' => ! empty($data['shipped_at']) ? $data['shipped_at'] : now(),
                'estimated_delivery' => $data['estimated_delivery'] ?? null,
                'notes' => $order->notes,
                'shipment_status' => 'SHIPPING',
            ]);

            $order->update(['status' => 'SHIPPING']);

            ActivityLogService::log('CREATE', 'shipments', $shipment->id, [
                'order_number' => $order->order_number,
                'tracking_code' => $shipment->tracking_code,
            ]);

            return $shipment;
        });
    }

    /**
     * Cambiar manualmente el estado del envío (y espejarlo en el pedido).
     *
     * Reglas:
     * - COURIER: solo puede pasar a DELIVERED después de READY_FOR_PICKUP.
     * - DELIVERED fija delivered_at y bloquea cambios posteriores.
     * - CANCEL solo desde PACKED o SHIPPING.
     */
    public function updateStatus(int $shipmentId, string $status): Shipment
    {
        $status = $this->normalizeStatus($status) ?? strtoupper($status);

        if (! in_array($status, $this->allowedStatuses(), true)) {
            throw new \Exception('Estado no válido.');
        }

        return DB::transaction(function () use ($shipmentId, $status) {
            $shipment = Shipment::lockForUpdate()->find($shipmentId);

            if (! $shipment) {
                throw new \Exception('Envío no encontrado.');
            }

            if ($shipment->shipment_status === 'DELIVERED') {
                throw new \Exception('El envío ya fue entregado y no se puede modificar.');
            }

            if ($status === 'CANCEL' && ! in_array($shipment->shipment_status, ['PACKED', 'SHIPPING'], true)) {
                throw new \Exception('Solo se puede cancelar un envío Empaquetado o Enviado.');
            }

            if ($status === 'CANCEL' && $shipment->shipment_status === 'SHIPPING') {
                $order = $shipment->order;
                if ($order && strtoupper($order->shipping_type) === 'COURIER') {
                    throw new \Exception('El envío no se puede cancelar porque fue enviado por courier.');
                }
            }

            // Un envío por courier debe avisarse como Listo para recojo antes
            // de confirmarse como Entregado; express mantiene su flujo.
            if ($status === 'DELIVERED') {
                $order = $shipment->order;

                if ($order
                    && strtoupper((string) $order->shipping_type) === 'COURIER'
                    && $shipment->shipment_status !== 'READY_FOR_PICKUP') {
                    throw new \Exception('Primero marca Listo para recojo.');
                }
            }

            if ($status === 'READY_FOR_PICKUP') {
                $order = $shipment->order;

                if (! $order || strtoupper((string) $order->shipping_type) !== 'COURIER') {
                    throw new \Exception('El estado "Listo para recojo" solo aplica a envíos por courier.');
                }

                if ($shipment->shipment_status !== 'SHIPPING') {
                    throw new \Exception('Solo un envío Enviado puede marcarse como Listo para recojo.');
                }
            }

            $shipment->update([
                'shipment_status' => $status,
                'ready_for_pickup_at' => $status === 'READY_FOR_PICKUP' ? now() : $shipment->ready_for_pickup_at,
                'delivered_at' => $status === 'DELIVERED' ? now() : $shipment->delivered_at,
            ]);

            $shipment->order()->update(['status' => $status]);

            ActivityLogService::log('UPDATE', 'shipments', $shipment->id, [
                'tracking_code' => $shipment->tracking_code,
                'status' => $status,
            ]);

            return $shipment->fresh();
        });
    }

    /**
     * Courier usa código de seguimiento; Express usa repartidor y vehículo.
     */
    private function fieldsForShippingType(Order $order, array $data): array
    {
        $isCourier = strtoupper((string) $order->shipping_type) === 'COURIER';
        $carrier = trim((string) ($data['carrier_tracking'] ?? ''));
        $courierName = trim((string) ($data['courier_name'] ?? ''));
        $person = trim((string) ($data['delivery_person'] ?? ''));
        $vehicle = trim((string) ($data['vehicle'] ?? ''));
        $deliveryPersonType = trim((string) ($data['delivery_person_type'] ?? ''));

        if ($isCourier) {
            if ($carrier === '') {
                throw new \Exception('El código de seguimiento es obligatorio para envíos Courier.');
            }

            if ($courierName === '') {
                throw new \Exception('El nombre del courier es obligatorio para envíos Courier.');
            }

            return [
                'carrier_tracking' => $carrier,
                'courier_name' => $courierName,
                'delivery_person' => null,
                'vehicle' => null,
            ];
        }

        if ($person === '') {
            throw new \Exception('El repartidor es obligatorio para envíos Express.');
        }

        if ($deliveryPersonType === '') {
            throw new \Exception('Selecciona el tipo de repartidor.');
        }

        if ($deliveryPersonType === 'Externo' && $vehicle === '') {
            throw new \Exception('Falta colocar la placa del vehículo.');
        }

        return [
            'carrier_tracking' => null,
            'courier_name' => null,
            'delivery_person' => $person,
            'vehicle' => $deliveryPersonType === 'Externo' ? $vehicle : null,
        ];
    }

    /**
     * Payload JSON para el modal de seguimiento.
     */
    public function detailPayload(Shipment $shipment): array
    {
        $shipment->loadMissing(['order.customer', 'order.address']);

        $order = $shipment->order;

        $items = [];
        if ($order) {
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
        }

        return [
            'id' => $shipment->id,
            'tracking_code' => $shipment->tracking_code,
            'carrier_tracking' => $shipment->carrier_tracking,
            'courier_name' => $shipment->courier_name,
            'status' => $shipment->shipment_status,
            'status_label' => $shipment->status_label,
            'status_color' => $shipment->status_color,
            'delivery_person' => $shipment->delivery_person,
            'vehicle' => $shipment->vehicle,
            'shipped_at' => $shipment->shipped_at?->format('d/m/Y h:i A'),
            'shipped_at_input' => $shipment->shipped_at?->format('Y-m-d'),
            'ready_for_pickup_at' => $shipment->ready_for_pickup_at?->format('d/m/Y h:i A'),
            'delivered_at' => $shipment->delivered_at?->format('d/m/Y h:i A'),
            'estimated_delivery' => $shipment->estimated_delivery?->format('d/m/Y'),
            'estimated_delivery_input' => $shipment->estimated_delivery?->format('Y-m-d'),
            'notes' => $shipment->notes,
            'created_at' => $shipment->created_at?->format('d/m/Y h:i A'),
            'whatsapp_url' => $order ? app(WhatsAppService::class)->pickupUrl($order) : null,
            'order' => $order ? [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'status_color' => $order->status_color,
                'shipping_type' => $order->shipping_type,
                'shipping_type_label' => $order->shipping_type === 'COURIER' ? 'Courier' : 'Express',
                'shipping_cost' => (float) $order->shipping_cost,
                'total' => (float) $order->total,
                'customer_name' => $order->customer?->full_name ?? '-',
                'customer_phone' => $order->address?->phone ?: $order->customer?->phone,
                'address_line' => $order->address?->address_line ?? '-',
                'district' => $order->address?->district ?? '-',
                'whatsapp_url' => app(WhatsAppService::class)->pickupUrl($order),
                'items' => $items,
            ] : null,
        ];
    }
}
