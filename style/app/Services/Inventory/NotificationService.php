<?php

namespace App\Services\Inventory;

use App\Models\Notification;
use App\Services\PushNotificationService;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Servicio de alertas de inventario.
 *
 * Evalúa el estado de stock de UNA TALLA y gestiona las alertas
 * asociadas (LOW_STOCK / OUT_OF_STOCK) para los usuarios con rol
 * ADMIN, MANAGER o WAREHOUSE.
 *
 * Estrategia: alerta por tipo, evaluada por talla.
 * - Una notificación LOW_STOCK por producto (lista todas las tallas bajas).
 * - Una notificación OUT_OF_STOCK por producto (lista todas las tallas agotadas).
 * - Nunca se mezclan tipos en una misma notificación.
 * - Se resuelven automáticamente cuando la condición desaparece.
 */
class NotificationService
{
    /**
     * Roles que reciben notificaciones de inventario.
     */
    private const INVENTORY_ROLES = ['ADMIN', 'MANAGER', 'WAREHOUSE'];

    /**
     * Punto de entrada principal.
     * Evalúa las tallas de un producto y crea/resuelve alertas por tipo.
     *
     * @param int $productId ID del producto a evaluar
     */
    public static function evaluate(int $productId): void
    {
        $product = Product::with('inventory')->find($productId);

        if (!$product || !$product->inventory) {
            return;
        }

        $isProductActive = $product->status === 'ACTIVE';

        // ── 1. Producto inactivo → resolver todas las alertas ──
        if (!$isProductActive) {
            self::resolveAllForProduct($productId);
            return;
        }

        // ── 2. Clasificar tallas por estado ──
        $sizes = self::classifySizes($productId);

        $outOfStockSizes = $sizes->where('status', 'OUT_OF_STOCK');
        $lowStockSizes  = $sizes->where('status', 'LOW_STOCK');

        // ── 3. Resolver/crear NOTIFICACIÓN OUT_OF_STOCK ──
        if ($outOfStockSizes->isEmpty()) {
            self::resolveType($productId, 'OUT_OF_STOCK');
        } else {
            self::ensureNotification($productId, 'OUT_OF_STOCK', $outOfStockSizes, $product->name);
        }

        // ── 4. Resolver/crear NOTIFICACIÓN LOW_STOCK ──
        if ($lowStockSizes->isEmpty()) {
            self::resolveType($productId, 'LOW_STOCK');
        } else {
            self::ensureNotification($productId, 'LOW_STOCK', $lowStockSizes, $product->name);
        }
    }

    /**
     * Clasifica cada talla del producto en OUT_OF_STOCK, LOW_STOCK o OK.
     *
     * @return Collection<int, array{size_id: int, size_name: string, stock: int, minimum_stock: int, status: string}>
     */
    private static function classifySizes(int $productId): Collection
    {
        $allSizes = DB::table('product_sizes')
            ->join('sizes', 'sizes.id', '=', 'product_sizes.size_id')
            ->where('product_sizes.product_id', $productId)
            ->where('product_sizes.status', 'ACTIVE')
            ->select(
                'sizes.id as size_id',
                'sizes.name as size_name',
                'product_sizes.stock',
                'product_sizes.minimum_stock'
            )
            ->get();

        return $allSizes->map(function ($size) {
            $stock = (int) $size->stock;
            $min   = (int) $size->minimum_stock;

            if ($stock <= 0) {
                $status = 'OUT_OF_STOCK';
            } elseif ($min > 0 && $stock <= $min) {
                $status = 'LOW_STOCK';
            } else {
                $status = 'OK';
            }

            return [
                'size_id'       => $size->size_id,
                'size_name'     => $size->size_name,
                'stock'         => $stock,
                'minimum_stock' => $min,
                'status'        => $status,
            ];
        });
    }

    /**
     * Asegura que exista una notificación activa del tipo indicado
     * con las tallas afectadas actuales. Si ya existe y es igual, no duplica.
     * Si cambió, la actualiza.
     */
    private static function ensureNotification(
        int         $productId,
        string      $type,
        Collection  $affectedSizes,
        string      $productName,
    ): void {
        $active = self::findActiveNotification($productId, $type);

        $message = self::buildMessage($productName, $type, $affectedSizes);

        if ($active) {
            // Verificar si el mensaje cambió (tallas afectadas diferentes)
            if ($active->message === $message) {
                return; // Misma condición → no duplicar
            }
            // Condición cambió → resolver la anterior y crear nueva
            $active->resolveForAll();
        }

        // Crear nueva notificación
        self::createNotification($productId, $type, $message, $affectedSizes);
    }

    /**
     * Construye el mensaje de la notificación según el tipo y las tallas afectadas.
     *
     * Formato: El producto "X" - Talla 6: Tiene 0 unidades.
     *          El producto "X" - Talla 6: Tiene 0 unidades, Talla 8: Tiene 2 unidades.
     */
    private static function buildMessage(
        string     $productName,
        string     $type,
        Collection $affectedSizes,
    ): string {
        $parts = $affectedSizes->map(function ($size) {
            $stock = $size['stock'];
            $unit  = $stock === 1 ? 'unidad' : 'unidades';
            return "Talla {$size['size_name']} : Tiene {$stock} {$unit}";
        });

        $sizeList = $parts->implode(', ');

        return "El producto \"{$productName}\" - {$sizeList}.";
    }

    /**
     * Crea la notificación y la asigna a los usuarios destinatarios.
     */
    private static function createNotification(
        int        $productId,
        string     $type,
        string     $message,
        Collection $affectedSizes,
    ): void {
        $title = $type === 'OUT_OF_STOCK' ? 'Producto agotado' : 'Stock bajo';

        $data = [
            'product_id'     => $productId,
            'affected_sizes' => $affectedSizes->values()->toArray(),
        ];

        $recipientIds = self::getRecipientUserIds();

        if (empty($recipientIds)) {
            return;
        }

        DB::beginTransaction();

        try {
            $notification = Notification::create([
                'type'    => $type,
                'title'   => $title,
                'message' => $message,
                'data'    => $data,
            ]);

            $pivotData = [];
            foreach ($recipientIds as $userId) {
                $pivotData[$userId] = [
                    'read_at'     => null,
                    'resolved_at' => null,
                    'created_at'  => now(),
                ];
            }

            $notification->users()->attach($pivotData);

            DB::commit();

            PushNotificationService::sendToAdmins(
                $title,
                $message,
                array_merge($data, [
                    'type' => $type,
                    'notification_id' => $notification->id,
                ])
            );

            Log::info("[NotificationService] Alerta creada: {$type} para producto #{$productId}", [
                'notification_id' => $notification->id,
                'affected_sizes'  => $affectedSizes->pluck('size_name'),
                'recipients'      => $recipientIds,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("[NotificationService] Error creando alerta: {$e->getMessage()}");
        }
    }

    /**
     * Resuelve una notificación activa de un tipo específico para un producto.
     */
    private static function resolveType(int $productId, string $type): void
    {
        $notification = self::findActiveNotification($productId, $type);

        if ($notification) {
            $notification->resolveForAll();

            Log::info("[NotificationService] Alerta resuelta: #{$notification->id} ({$type}) para producto #{$productId}");
        }
    }

    /**
     * Resuelve TODAS las notificaciones activas de un producto (cualquier tipo).
     */
    private static function resolveAllForProduct(int $productId): void
    {
        $activeNotifications = Notification::where(function ($q) use ($productId) {
                $q->where('type', 'LOW_STOCK')
                  ->orWhere('type', 'OUT_OF_STOCK');
            })
            ->whereJsonContains('data->product_id', $productId)
            ->whereHas('users', function ($q) {
                $q->whereNull('resolved_at');
            })
            ->get();

        foreach ($activeNotifications as $notification) {
            $notification->resolveForAll();

            Log::info("[NotificationService] Alerta resuelta: #{$notification->id} ({$notification->type}) para producto #{$productId}");
        }
    }

    /**
     * Busca una notificación activa (no resuelta) para un producto Y tipo específico.
     */
    private static function findActiveNotification(int $productId, string $type): ?Notification
    {
        return Notification::where('type', $type)
            ->whereJsonContains('data->product_id', $productId)
            ->whereHas('users', function ($q) {
                $q->whereNull('resolved_at');
            })
            ->first();
    }

    /**
     * Retorna los IDs de los usuarios con rol ADMIN, MANAGER o WAREHOUSE
     * que estén activos.
     *
     * @return int[]
     */
    private static function getRecipientUserIds(): array
    {
        return DB::table('users')
            ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('users.status', 'ACTIVE')
            ->whereIn('roles.name', self::INVENTORY_ROLES)
            ->pluck('users.id')
            ->toArray();
    }
}
