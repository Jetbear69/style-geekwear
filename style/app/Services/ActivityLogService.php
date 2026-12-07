<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Registra eventos del sistema en audit_logs y los traduce
 * a formato narrativo para la sección "Actividad reciente".
 */
class ActivityLogService
{
    /**
     * Registra un evento. Nunca debe romper el flujo principal.
     */
    public static function log(
        string $action,
        string $table,
        int $recordId,
        ?array $newValues = null,
        ?array $oldValues = null,
        ?int $userId = null
    ): void {
        try {
            $admin = auth('web')->user();
            $customer = auth('customer')->user();

            $newValues ??= [];

            if (! isset($newValues['actor_name'])) {
                if ($admin) {
                    $newValues['actor_name'] = $admin->full_name;
                    $newValues['actor_type'] = 'admin';
                } elseif ($customer) {
                    $newValues['actor_name'] = $customer->full_name;
                    $newValues['actor_type'] = 'customer';
                }
            }

            AuditLog::create([
                'user_id' => $userId ?? $admin?->id,
                'action' => $action,
                'table_name' => $table,
                'record_id' => $recordId,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Obtiene las actividades recientes en formato narrativo.
     */
    public static function recent(int $limit = 5): array
    {
        $activities = collect();

        AuditLog::with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take($limit * 2)
            ->get()
            ->each(function (AuditLog $log) use ($activities) {
                $formatted = self::format($log);
                if ($formatted) {
                    $activities->push($formatted);
                }
            });

        User::whereNotNull('last_login_at')
            ->orderByDesc('last_login_at')
            ->take(3)
            ->get()
            ->each(function (User $user) use ($activities) {
                $activities->push([
                    'icon' => 'user',
                    'icon_bg' => 'bg-[#EFF6FF] text-[#2563EB]',
                    'title' => 'Usuario inició sesión',
                    'detail' => $user->full_name,
                    'timestamp' => $user->last_login_at,
                ]);
            });

        return $activities
            ->sortByDesc(fn (array $activity) => $activity['timestamp']?->getTimestamp() ?? 0)
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Traduce un registro de auditoría a título + detalle + icono.
     */
    private static function format(AuditLog $log): ?array
    {
        $user = $log->user?->full_name ?? 'Sistema';
        $new = $log->new_values ?? [];

        // Registros antiguos no guardaban los datos del cliente: se
        // recuperan desde el pedido para no mostrar "Sistema".
        if ($log->table_name === 'orders' && empty($new['customer_name'])) {
            $order = Order::with('customer')->find($log->record_id);
            if ($order) {
                $new['customer_name'] = $order->customer?->full_name;
                $new['order_number'] ??= $order->order_number;
            }
        }

        return match ($log->table_name) {
            'orders' => (function () use ($log, $new, $user) {
                $number = $new['order_number'] ?? ('#'.$log->record_id);
                $status = $new['status'] ?? null;
                $isCancel = $log->action === 'UPDATE' && $status === 'CANCEL';

                $title = match (true) {
                    $log->action === 'CREATE' => 'Nuevo pedido '.$number,
                    $log->action === 'UPDATE' && $status === 'CANCEL' => 'Pedido cancelado '.$number,
                    $log->action === 'UPDATE' && $status === 'PACKED' => 'Pedido empaquetado '.$number,
                    $log->action === 'UPDATE' && $status === 'PREPARING' => 'Pedido en preparación '.$number,
                    $log->action === 'UPDATE' && $status === 'SHIPPING' => 'Pedido enviado '.$number,
                    $log->action === 'UPDATE' && $status === 'READY_FOR_PICKUP' => 'Pedido listo para recojo '.$number,
                    $log->action === 'UPDATE' && $status === 'DELIVERED' => 'Pedido entregado '.$number,
                    $log->action === 'UPDATE' => 'Pedido actualizado '.$number,
                    default => 'Pedido '.$number,
                };

                $detail = 'Cliente: '.(($new['customer_name'] ?? null) ?: $user);

                if ($isCancel) {
                    $cancelledBy = $new['actor_name'] ?? null;

                    if (! $cancelledBy && ! empty($log->old_values['by'])) {
                        $actor = (string) $log->old_values['by'];
                        if (str_starts_with($actor, 'customer:')) {
                            $cancelledBy = Customer::find((int) substr($actor, 9))?->full_name;
                        }
                    }

                    $cancelledBy ??= $log->user?->full_name;

                    if ($cancelledBy) {
                        $detail .= ' · Cancelado por: '.$cancelledBy;
                    }
                }

                return [
                    'icon' => $isCancel ? 'x-circle' : 'shopping-cart',
                    'icon_bg' => $isCancel ? 'bg-[#FEF2F2] text-[#DC2626]' : 'bg-[#F3E8FF] text-[#7C3AED]',
                    'title' => $title,
                    'detail' => $detail,
                    'timestamp' => $log->created_at,
                ];
            })(),
            'payments' => (function () use ($log, $new) {
                $payment = Payment::with('order')->find($log->record_id);
                $number = $new['order_number'] ?? $payment?->order?->order_number ?? ('Pedido #'.$log->record_id);
                $status = $new['payment_status'] ?? $payment?->payment_status;
                $provider = $new['provider'] ?? $payment?->provider;

                $title = match ($status) {
                    'REFUNDED' => 'Pago reembolsado',
                    'REJECTED' => 'Pago rechazado',
                    default => 'Pago aprobado',
                };

                $actor = $new['actor_name'] ?? null;
                if (! $actor && $provider === MercadoPagoService::PROVIDER) {
                    $actor = 'Mercado Pago';
                }
                $actor ??= $log->user?->full_name;

                $detail = trim(
                    $number
                    .(isset($new['amount']) ? ' / S/ '.number_format((float) $new['amount'], 2) : '')
                    .(isset($new['payment_method']) ? ' ('.$new['payment_method'].')' : '')
                );

                if ($status === 'APPROVED' && $actor) {
                    $detail .= ' · Aprobado por: '.$actor;
                }

                return [
                    'icon' => 'credit-card',
                    'icon_bg' => $status === 'REJECTED'
                        ? 'bg-[#FEF2F2] text-[#DC2626]'
                        : 'bg-[#ECFDF5] text-[#059669]',
                    'title' => $title,
                    'detail' => $detail,
                    'timestamp' => $log->created_at,
                ];
            })(),
            'products' => $log->action === 'CREATE'
                ? [
                    'icon' => 'package',
                    'icon_bg' => 'bg-[#F3E8FF] text-[#7C3AED]',
                    'title' => 'Producto creado',
                    'detail' => $new['name'] ?? 'Producto #'.$log->record_id,
                    'timestamp' => $log->created_at,
                ]
                : [
                    'icon' => 'package',
                    'icon_bg' => 'bg-[#ECFDF5] text-[#059669]',
                    'title' => 'Stock actualizado',
                    'detail' => $new['name'] ?? 'Producto #'.$log->record_id,
                    'timestamp' => $log->created_at,
                ],
            default => null,
        };
    }

    /**
     * Query base para exportar el log a CSV.
     */
    public static function exportQuery()
    {
        return DB::table('audit_logs as a')
            ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->select(
                'a.created_at',
                DB::raw("COALESCE(CONCAT(u.first_name, ' ', u.last_name), 'Sistema') as user_name"),
                'a.action',
                'a.table_name',
                'a.record_id'
            )
            ->orderByDesc('a.created_at');
    }

    /**
     * Exporta el log de auditoría a CSV usando el mismo conjunto
     * de registros recientes que se muestra en el dashboard.
     */
    public static function exportRecentAsCsv(int $limit = 5): array
    {
        $rows = collect();

        AuditLog::with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take($limit * 2)
            ->get()
            ->each(function (AuditLog $log) use ($rows) {
                $formatted = self::format($log);
                if ($formatted) {
                    $rows->push([
                        'Fecha' => $log->created_at,
                        'Usuario' => $log->user?->full_name ?? 'Sistema',
                        'Acción' => $log->action,
                        'Módulo' => $log->table_name,
                        'Registro ID' => $log->record_id,
                        'Título' => $formatted['title'],
                        'Detalle' => $formatted['detail'],
                    ]);
                }
            });

        User::whereNotNull('last_login_at')
            ->orderByDesc('last_login_at')
            ->take(3)
            ->get()
            ->each(function (User $user) use ($rows) {
                $rows->push([
                    'Fecha' => $user->last_login_at,
                    'Usuario' => $user->full_name,
                    'Acción' => 'login',
                    'Módulo' => 'users',
                    'Registro ID' => $user->id,
                    'Título' => 'Usuario inició sesión',
                    'Detalle' => '',
                ]);
            });

        return $rows
            ->sortByDesc(fn (array $row) => $row['Fecha']?->getTimestamp() ?? 0)
            ->take($limit)
            ->values()
            ->all();
    }
}
