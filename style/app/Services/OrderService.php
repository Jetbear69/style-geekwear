<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Normalize order origin from various input formats.
     * 'Manual' (panel) y 'TIENDA' (futura tienda física) se guardan como STORE.
     */
    public function normalizeOrigin(?string $value): ?string
    {
        return match (strtoupper((string) $value)) {
            'MANUAL', 'TIENDA', 'STORE' => 'STORE',
            'WEB' => 'WEB',
            default => null,
        };
    }

    /**
     * Normalize shipping type from various input formats.
     * COURIER y EXPRESS permiten costo de envío editable.
     */
    public function normalizeShippingType(?string $value): string
    {
        return match (strtoupper((string) $value)) {
            'COURIER' => 'COURIER',
            default => 'EXPRESS',
        };
    }

    /**
     * Normalize order status from various input formats.
     */
    public function normalizeStatus(?string $value): ?string
    {
        return match (strtoupper((string) $value)) {
            'EN PREPARACIÓN', 'PREPARING' => 'PREPARING',
            'EMPAQUETADO', 'PACKED' => 'PACKED',
            'ENVIADO', 'SHIPPING' => 'SHIPPING',
            'ENTREGADO', 'DELIVERED' => 'DELIVERED',
            'CANCELADO', 'CANCEL' => 'CANCEL',
            default => null,
        };
    }

    /**
     * Format a filter field value into a human-readable label.
     */
    public function formatFilterLabel(string $field, ?string $value): string
    {
        if ($value === null || $value === '' || $value === 'Todos') {
            return 'Todos';
        }

        return match ($field) {
            'origin' => match (strtoupper($value)) {
                'STORE' => 'Manual',
                'WEB' => 'Web',
                default => ucfirst($value),
            },
            'status' => match (strtoupper($value)) {
                'PREPARING' => 'En preparación',
                'PACKED' => 'Empaquetado',
                'SHIPPING' => 'Enviado',
                'DELIVERED' => 'Entregado',
                'CANCEL' => 'Cancelado',
                default => ucfirst($value),
            },
            default => ucfirst($value),
        };
    }

    /**
     * Build the base query for order listing with optional filters.
     * Returns the Builder so caller can decide to paginate or get all.
     */
    public function buildQuery(array $filters = []): Builder
    {
        return Order::with('customer')
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('order_number', 'like', "%{$s}%")
                    ->orWhereHas('customer', fn ($cq) => $cq
                        ->where('first_name', 'like', "%{$s}%")
                        ->orWhere('last_name', 'like', "%{$s}%")
                        ->orWhere('dni', 'like', "%{$s}%")
                        ->orWhere('phone', 'like', "%{$s}%")
                    );
            }))
            ->when($filters['origin'] ?? null, fn ($q, $o) => $q->where('origin', $this->normalizeOrigin($o)))
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $this->normalizeStatus($s)))
            ->when($filters['payment_method'] ?? null, fn ($q, $pm) => $q->where('payment_method', $pm))
            ->when($filters['date_from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['date_to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest();
    }

    /**
     * Extract filter values from a Request-like object into an array.
     */
    public function extractFilters($request): array
    {
        return [
            'search' => $request->filled('search') ? $request->search : null,
            'origin' => $request->filled('origin') && $request->origin !== 'Todos' ? $request->origin : null,
            'type' => $request->filled('type') && $request->type !== 'Todos' ? $request->type : null,
            'status' => $request->filled('status') && $request->status !== 'Todos' ? $request->status : null,
            'payment_method' => $request->filled('payment_method') && $request->payment_method !== 'Todos' ? $request->payment_method : null,
            'date_from' => $request->filled('date_from') ? $request->date_from : null,
            'date_to' => $request->filled('date_to') ? $request->date_to : null,
        ];
    }

    /**
     * Check if any filters are active.
     */
    public function hasActiveFilters(array $filters): bool
    {
        return collect($filters)->filter()->isNotEmpty();
    }

    /**
     * Get the next order number.
     */
    public function nextOrderNumber(): string
    {
        return Order::nextOrderNumber();
    }

    /**
     * Create a new order with its items and deduct inventory stock.
     *
     * Flow: validate stock → create order → create items → deduct stock →
     *       update inventories → register SALE movements.
     *
     * Everything runs inside a single DB transaction.
     *
     * @throws \Exception If stock is insufficient or any step fails.
     */
    public function createOrder(array $validated): Order
    {
        $orderNumber = $this->nextOrderNumber();
        $isVenta = strtoupper($validated['type'] ?? '') === 'VENTA';

        $subtotal = collect($validated['items'])->sum(
            fn ($item) => $item['quantity'] * $item['unit_price']
        );

        $discount = max(0.0, (float) ($validated['discount'] ?? 0));
        $shippingType = $this->normalizeShippingType($validated['shipping_type'] ?? null);
        $shippingCost = max(0.0, (float) ($validated['shipping_cost'] ?? 0));
        $total = max(0.0, $subtotal - $discount + $shippingCost);

        // Estado del pago: los pedidos del panel nacen pagados; los web (pendientes de comprobante) PENDING.
        $paymentMethod = match (strtoupper($validated['payment_method'] ?? '')) {
            'YAPE' => 'YAPE',
            'PLIN' => 'PLIN',
            'TRANSFERENCIA', 'TRANSFER' => 'TRANSFER',
            'TARJETA', 'CARD' => 'CARD',
            'EFECTIVO', 'CASH' => 'CASH',
            default => null,
        };

        $paymentStatus = match (strtoupper($validated['payment_status'] ?? '')) {
            'PAGADO', 'APPROVED', 'PAID' => 'APPROVED',
            'PENDIENTE', 'PENDING' => 'PENDING',
            'RECHAZADO', 'REJECTED' => 'REJECTED',
            'REEMBOLSADO', 'REFUNDED' => 'REFUNDED',
            default => 'APPROVED',
        };

        $order = DB::transaction(function () use ($validated, $orderNumber, $discount, $subtotal, $shippingType, $shippingCost, $total, $isVenta, $paymentMethod, $paymentStatus) {
            // 1. Dirección: la reutiliza si viene address_id; si no, la crea.
            $customer = Customer::findOrFail($validated['customer_id']);

            $address = null;
            if (! empty($validated['address_id'])) {
                $address = Address::where('customer_id', $validated['customer_id'])
                    ->findOrFail((int) $validated['address_id']);
            } else {
                $address = Address::create([
                    'customer_id' => $validated['customer_id'],
                    'alias' => $customer->full_name,
                    'recipient_name' => $customer->full_name,
                    'phone' => $validated['phone'] ?? null,
                    'district' => $validated['district'] ?? null,
                    'address_line' => $validated['address'],
                    'reference' => $validated['note'] ?? null,
                    'is_default' => false,
                ]);
            }

            // 2. Crear el pedido
            $order = Order::create([
                'customer_id' => $validated['customer_id'],
                'address_id' => $address->id,
                'order_number' => $orderNumber,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_cost' => $shippingCost,
                'shipping_type' => $shippingType,
                'total' => $total,
                'status' => 'PREPARING',
                'payment_status' => match ($paymentStatus) {
                    'PENDING' => 'PENDING',
                    // Un pago rechazado nunca debe marcar el pedido como pagado:
                    // queda pendiente hasta que se regularice o se cancele.
                    'REJECTED' => 'PENDING',
                    'REFUNDED' => 'REFUNDED',
                    default => 'PAID',
                },
                'origin' => $this->normalizeOrigin($validated['origin'] ?? null) ?? 'STORE',
                'type' => $validated['type'],
                'payment_method' => $validated['payment_method'] ?? null,
                'notes' => $validated['note'] ?? null,
            ]);

            // 3. Crear el pago asociado (PENDING: aún no hay comprobante ni pasarela).
            $payment = Payment::create([
                'order_id' => $order->id,
                'transaction_code' => Payment::nextTransactionCode(),
                'payment_method' => $paymentMethod ?? 'CASH',
                'amount' => $total,
                'payment_status' => $paymentStatus,
                'paid_at' => $paymentStatus === 'PENDING' ? null : now(),
            ]);

            // 4. Para pedidos de tipo Venta: crear items y descontar stock
            if ($isVenta) {
                $this->createOrderItems($order, $validated['items']);
                $this->deductStock($order, $validated['items']);
            }

            // 5. Registrar actividad (fuera del flujo crítico: no rompe si falla)
            ActivityLogService::log('CREATE', 'orders', $order->id, [
                'order_number' => $orderNumber,
                'customer_name' => $customer->full_name,
                'total' => $total,
            ]);
            if ($paymentStatus === 'APPROVED') {
                ActivityLogService::log('CREATE', 'payments', $payment->id, [
                    'order_number' => $orderNumber,
                    'amount' => $total,
                    'payment_method' => $payment->payment_method,
                ]);
            }

            return $order;
        });

        if ($paymentStatus === 'PENDING') {
            $pendingPayment = $order->payments()->latest('id')->first();

            if ($pendingPayment) {
                AdminNotificationService::pendingPayment($pendingPayment);
            }
        }

        return $order;
    }

    /**
     * Create order_items records for a Venta order.
     *
     * Converts size name (e.g. "M") to size_id and computes subtotal per item.
     */
    private function createOrderItems(Order $order, array $items): void
    {
        foreach ($items as $item) {
            $productId = $item['product_id'];
            $quantity = (int) $item['quantity'];
            $unitPrice = (float) $item['unit_price'];
            $sizeId = $this->resolveSizeId($productId, $item['size'] ?? null);

            DB::table('order_items')->insert([
                'order_id' => $order->id,
                'product_id' => $productId,
                'size_id' => $sizeId,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $quantity * $unitPrice,
                'created_at' => now(),
            ]);
        }
    }

    /**
     * Validate and deduct stock for all items in a Venta order.
     *
     * Steps:
     * 1. Validate that every item has sufficient stock.
     * 2. Deduct from product_sizes.stock.
     * 3. Update inventories.current_stock and availability.
     * 4. Register SALE movements in inventory_movements.
     *
     * @throws \Exception If any item has insufficient stock.
     */
    private function deductStock(Order $order, array $items): void
    {
        // Group items by product_id for efficient processing
        $itemsByProduct = collect($items)->groupBy('product_id');

        foreach ($itemsByProduct as $productId => $productItems) {
            $inventory = DB::table('inventories')
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if (! $inventory) {
                throw new \Exception("El producto ID {$productId} no tiene registro de inventario.");
            }

            foreach ($productItems as $item) {
                $sizeId = $this->resolveSizeId($productId, $item['size'] ?? null);
                $requestedQty = (int) $item['quantity'];

                if (! $sizeId) {
                    throw new \Exception("No se pudo resolver la talla '{$item['size']}' para el producto ID {$productId}.");
                }

                // Lock the product_size row for update
                $productSize = DB::table('product_sizes')
                    ->where('product_id', $productId)
                    ->where('size_id', $sizeId)
                    ->lockForUpdate()
                    ->first();

                if (! $productSize) {
                    throw new \Exception("El producto ID {$productId} no tiene la talla solicitada registrada.");
                }

                if ((int) $productSize->stock < $requestedQty) {
                    $sizeName = DB::table('sizes')->where('id', $sizeId)->value('name');
                    $productName = DB::table('products')->where('id', $productId)->value('name');
                    throw new \Exception(
                        "Stock insuficiente para \"{$productName}\" talla {$sizeName}: " .
                        "disponible {$productSize->stock}, solicitado {$requestedQty}."
                    );
                }

                $previousStock = (int) $productSize->stock;
                $newStock = $previousStock - $requestedQty;

                // Deduct from product_sizes
                DB::table('product_sizes')
                    ->where('product_id', $productId)
                    ->where('size_id', $sizeId)
                    ->update(['stock' => $newStock]);

                // Register SALE movement
                DB::table('inventory_movements')->insert([
                    'inventory_id' => $inventory->id,
                    'size_id' => $sizeId,
                    'user_id' => auth('web')->id(),
                    'movement_type' => 'SALE',
                    'motivo' => "Venta - Pedido {$order->order_number}",
                    'quantity' => -$requestedQty,
                    'previous_stock' => $previousStock,
                    'current_stock' => $newStock,
                    'observation' => null,
                    'reference_type' => 'ORDER',
                    'reference_id' => $order->id,
                    'created_at' => now(),
                ]);
            }

            // Recalculate inventory totals for this product
            $this->refreshInventory($productId, $inventory->id);
        }
    }

    /**
     * Marcar un pedido como Empaquetado (PREPARING → PACKED).
     * Se usa desde el detalle del pedido antes de crear el envío.
     */
    public function packOrder(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            $order = Order::lockForUpdate()->find($orderId);

            if (! $order) {
                throw new \Exception('Pedido no encontrado.');
            }

            if ($order->status === 'CANCEL') {
                throw new \Exception("El pedido {$order->order_number} está cancelado.");
            }

            if ($order->payment_status === 'PENDING') {
                throw new \Exception("No se puede empaquetar: el pago del pedido {$order->order_number} aún está pendiente. Confírmalo en la sección Pagos.");
            }

            if ($order->status === 'PACKED') {
                return $order;
            }

            if ($order->status !== 'PREPARING') {
                throw new \Exception('Solo se puede empaquetar un pedido En preparación.');
            }

            $order->update(['status' => 'PACKED']);

            ActivityLogService::log('UPDATE', 'orders', $order->id, [
                'order_number' => $order->order_number,
                'status' => 'PACKED',
            ]);

            return $order->fresh();
        });
    }

    /**
     * Cancel an order and restore inventory stock.
     *
     * Steps:
     * 1. Verify the order exists and is cancellable.
     * 2. Check that stock has not already been restored (idempotent).
     * 3. Restore product_sizes.stock.
     * 4. Update inventories.current_stock and availability.
     * 5. Register RETURN movements.
     * 6. Update order status to CANCEL.
     *
     * @throws \Exception If the order cannot be cancelled or stock cannot be restored.
     */
    public function cancelOrder(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            $order = Order::with([])->lockForUpdate()->find($orderId);

            if (! $order) {
                throw new \Exception("Pedido no encontrado.");
            }

            if ($order->status === 'CANCEL') {
                throw new \Exception("El pedido {$order->order_number} ya está cancelado.");
            }

            if ($order->status === 'SHIPPING' && strtoupper($order->shipping_type) === 'COURIER') {
                throw new \Exception('El pedido no se puede cancelar porque fue enviado por courier.');
            }

            if (! in_array($order->status, ['PREPARING', 'PACKED', 'SHIPPING'], true)) {
                throw new \Exception('Solo se pueden cancelar pedidos en preparación, empaquetados o enviados (express).');
            }

            // Only restore stock for Venta orders
            if (strtoupper($order->type) === 'VENTA') {
                // Check if stock was already restored (idempotent protection)
                $alreadyRestored = DB::table('inventory_movements')
                    ->where('reference_type', 'ORDER')
                    ->where('reference_id', $orderId)
                    ->where('movement_type', 'RETURN')
                    ->exists();

                if (! $alreadyRestored) {
                    $this->restoreStock($order);
                }
            }

            $previousStatus = $order->status;
            $order->update(['status' => 'CANCEL']);
            $order->loadMissing('customer');

            ActivityLogService::log('UPDATE', 'orders', $order->id, [
                'status' => 'CANCEL',
                'order_number' => $order->order_number,
                'customer_name' => $order->customer?->full_name,
            ], [
                'status' => $previousStatus,
            ]);

            // Marcar el pago asociado como reembolsado si existe
            $payment = \App\Models\Payment::where('order_id', $order->id)->first();
            if ($payment && in_array($payment->payment_status, ['PAID', 'APPROVED'], true)) {
                $payment->update(['payment_status' => 'REFUNDED']);
            } elseif ($payment && $payment->payment_status === 'PENDING') {
                $payment->update(['payment_status' => 'REJECTED']);
            }

            if ($payment) {
                AdminNotificationService::resolvePaymentNotifications($payment->id);
            }

            return $order;
        });
    }

    /**
     * Restore inventory stock for all items in an order.
     *
     * This is the reverse of deductStock: adds quantities back, updates
     * inventories, and registers RETURN movements.
     */
    private function restoreStock(Order $order): void
    {
        $orderItems = DB::table('order_items')
            ->where('order_id', $order->id)
            ->get();

        $itemsByProduct = $orderItems->groupBy('product_id');

        foreach ($itemsByProduct as $productId => $productItems) {
            $inventory = DB::table('inventories')
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if (! $inventory) {
                continue; // Skip if no inventory record (shouldn't happen)
            }

            foreach ($productItems as $item) {
                $sizeId = $item->size_id;
                $restoreQty = (int) $item->quantity;

                if (! $sizeId) {
                    continue; // Skip items without size
                }

                $productSize = DB::table('product_sizes')
                    ->where('product_id', $productId)
                    ->where('size_id', $sizeId)
                    ->lockForUpdate()
                    ->first();

                if (! $productSize) {
                    continue; // Size no longer exists
                }

                $previousStock = (int) $productSize->stock;
                $newStock = $previousStock + $restoreQty;

                // Restore to product_sizes
                DB::table('product_sizes')
                    ->where('product_id', $productId)
                    ->where('size_id', $sizeId)
                    ->update(['stock' => $newStock]);

                // Register RETURN movement
                DB::table('inventory_movements')->insert([
                    'inventory_id' => $inventory->id,
                    'size_id' => $sizeId,
                    'user_id' => auth('web')->id(),
                    'movement_type' => 'RETURN',
                    'motivo' => "Devolución - Pedido {$order->order_number} cancelado",
                    'quantity' => $restoreQty,
                    'previous_stock' => $previousStock,
                    'current_stock' => $newStock,
                    'observation' => null,
                    'reference_type' => 'ORDER',
                    'reference_id' => $order->id,
                    'created_at' => now(),
                ]);
            }

            // Recalculate inventory totals for this product
            $this->refreshInventory($productId, $inventory->id);
        }
    }

    /**
     * Refresh the inventories record for a product.
     *
     * Recalculates current_stock as the sum of all product_sizes stocks,
     * and updates availability based on current vs minimum stock.
     */
    private function refreshInventory(int $productId, int $inventoryId): void
    {
        $totals = DB::table('product_sizes')
            ->where('product_id', $productId)
            ->selectRaw('COALESCE(SUM(stock), 0) as total_stock, COALESCE(SUM(minimum_stock), 0) as total_min')
            ->first();

        $totalStock = (int) $totals->total_stock;
        $totalMin = (int) $totals->total_min;

        $availability = match (true) {
            $totalStock <= 0 => 'AGOTADO',
            $totalMin > 0 && $totalStock <= $totalMin => 'STOCK BAJO',
            default => 'EN STOCK',
        };

        DB::table('inventories')
            ->where('id', $inventoryId)
            ->update([
                'current_stock' => $totalStock,
                'minimum_stock' => $totalMin,
                'availability' => $availability,
                'updated_at' => now(),
            ]);

        // Evaluate stock alerts
        \App\Services\Inventory\NotificationService::evaluate($productId);
    }

    /**
     * Resolve a size name (e.g. "M") to its size_id.
     *
     * @return int|null The size_id or null if not found.
     */
    private function resolveSizeId(?int $productId, ?string $sizeName): ?int
    {
        if (! $sizeName || $sizeName === '') {
            return null;
        }

        return DB::table('product_sizes as ps')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->where('ps.product_id', $productId)
            ->where('s.name', $sizeName)
            ->value('ps.size_id');
    }

    /**
     * Build the summary header for CSV export.
     */
    public function buildExportSummary(array $filters): array
    {
        $summary = [];

        foreach (['origin', 'type', 'status', 'payment_method'] as $field) {
            $value = $filters[$field] ?? null;
            if ($value) {
                $summary[] = [
                    match ($field) {
                        'origin' => 'Origen',
                        'type' => 'Tipo',
                        'status' => 'Estado',
                        'payment_method' => 'Método de pago',
                        default => ucfirst($field),
                    },
                    $this->formatFilterLabel($field, $value),
                ];
            }
        }

        if ($filters['date_from'] ?? null) {
            $summary[] = ['Fecha desde', $filters['date_from']];
        }
        if ($filters['date_to'] ?? null) {
            $summary[] = ['Fecha hasta', $filters['date_to']];
        }

        return $summary;
    }
}
