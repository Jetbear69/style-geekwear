<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminNotificationService
{
    public const TYPE_PAYMENT_PENDING = 'PAYMENT_PENDING';

    public const TYPE_PAYMENT_PENDING_URGENT = 'PAYMENT_PENDING_URGENT';

    private const PAYMENT_ROLES = ['ADMIN', 'MANAGER'];

    /**
     * Crea una notificación de pago pendiente (una por pago, sin duplicar).
     */
    public static function pendingPayment(Payment $payment): void
    {
        $order = $payment->order;

        if (! $order) {
            return;
        }

        $exists = Notification::where('type', self::TYPE_PAYMENT_PENDING)
            ->whereJsonContains('data->payment_id', $payment->id)
            ->whereHas('users', fn ($q) => $q->whereNull('resolved_at'))
            ->exists();

        if ($exists) {
            return;
        }

        $method = $payment->payment_method_label ?: $payment->payment_method;
        $amount = number_format((float) $payment->amount, 2);

        self::send(
            self::TYPE_PAYMENT_PENDING,
            'Pago pendiente',
            "{$order->order_number} · S/ {$amount} · {$method} — esperando comprobante.",
            self::paymentData($payment, $order),
            self::PAYMENT_ROLES
        );
    }

    /**
     * Recordatorio para un pago pendiente que está por vencer (reserva de 24h).
     */
    public static function pendingPaymentReminder(Payment $payment, int $hoursLeft): void
    {
        $order = $payment->order;

        if (! $order) {
            return;
        }

        $exists = Notification::where('type', self::TYPE_PAYMENT_PENDING_URGENT)
            ->whereJsonContains('data->payment_id', $payment->id)
            ->whereHas('users', fn ($q) => $q->whereNull('resolved_at'))
            ->exists();

        if ($exists) {
            return;
        }

        $method = $payment->payment_method_label ?: $payment->payment_method;
        $amount = number_format((float) $payment->amount, 2);
        $timeText = $hoursLeft > 0
            ? 'vence en '.$hoursLeft.' '.($hoursLeft === 1 ? 'hora' : 'horas')
            : 'plazo vencido';

        self::send(
            self::TYPE_PAYMENT_PENDING_URGENT,
            'Pago pendiente por vencer',
            "{$order->order_number} · S/ {$amount} · {$method} — {$timeText}.",
            array_merge(self::paymentData($payment, $order), ['hours_left' => $hoursLeft]),
            self::PAYMENT_ROLES
        );
    }

    /**
     * Resuelve las notificaciones de pago de un pago (pendiente y recordatorio).
     */
    public static function resolvePaymentNotifications(int $paymentId): void
    {
        $notifications = Notification::whereIn('type', [
            self::TYPE_PAYMENT_PENDING,
            self::TYPE_PAYMENT_PENDING_URGENT,
        ])
            ->whereJsonContains('data->payment_id', $paymentId)
            ->whereHas('users', fn ($q) => $q->whereNull('resolved_at'))
            ->get();

        foreach ($notifications as $notification) {
            $notification->resolveForAll();
        }
    }

    /**
     * Crea una notificación y la asigna a los usuarios activos con los roles dados.
     */
    public static function send(string $type, string $title, string $message, array $data, array $roles): ?Notification
    {
        $recipientIds = self::recipientIds($roles);

        if (empty($recipientIds)) {
            return null;
        }

        try {
            $notification = DB::transaction(function () use ($type, $title, $message, $data, $recipientIds) {
                $notification = Notification::create([
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'data' => $data,
                ]);

                $pivotData = [];
                foreach ($recipientIds as $userId) {
                    $pivotData[$userId] = [
                        'read_at' => null,
                        'resolved_at' => null,
                        'created_at' => now(),
                    ];
                }

                $notification->users()->attach($pivotData);

                return $notification;
            });
        } catch (\Throwable $e) {
            Log::error("[AdminNotificationService] Error creando notificación {$type}: {$e->getMessage()}");

            return null;
        }

        PushNotificationService::sendToAdmins(
            $title,
            $message,
            array_merge($data, ['type' => $type, 'notification_id' => $notification->id])
        );

        return $notification;
    }

    private static function paymentData(Payment $payment, $order): array
    {
        $method = $payment->payment_method_label ?: $payment->payment_method;

        return [
            'payment_id' => $payment->id,
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'amount' => (float) $payment->amount,
            'method' => $method,
            'url' => route('admin.payments.index', [
                'status' => 'Pendiente',
                'open_payment' => $payment->id,
            ]),
        ];
    }

    /**
     * @return int[]
     */
    private static function recipientIds(array $roles): array
    {
        return DB::table('users')
            ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('users.status', 'ACTIVE')
            ->whereIn('roles.name', $roles)
            ->pluck('users.id')
            ->toArray();
    }
}
