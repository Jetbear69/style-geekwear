<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Net\MPSearchRequest;
use MercadoPago\Resources\Payment as MercadoPagoPayment;
use RuntimeException;

class MercadoPagoService
{
    public const PROVIDER = 'MERCADOPAGO';

    public function isConfigured(): bool
    {
        return filled(config('services.mercadopago.access_token'));
    }

    /**
     * Crea la preferencia de Checkout Pro para un pedido y devuelve la URL
     * a la que se debe redirigir al cliente.
     *
     * @return array{preference_id: string, init_point: string}
     */
    public function createPreference(Order $order): array
    {
        $this->boot();

        $order->loadMissing(['customer', 'payments']);

        $payment = $order->payments->first();
        if (! $payment) {
            throw new RuntimeException('El pedido no tiene un pago asociado.');
        }

        $backUrl = route('cart.mp.result', ['order' => $order->id]);

        $payload = [
            'items' => [[
                'id' => (string) $order->order_number,
                'title' => "Pedido {$order->order_number} - Style Geek Wear",
                'description' => 'Compra online',
                'category_id' => 'fashion',
                'quantity' => 1,
                'currency_id' => 'PEN',
                'unit_price' => round((float) $order->total, 2),
            ]],
            'external_reference' => (string) $order->id,
            'statement_descriptor' => 'STYLEGEEKWEAR',
            'notification_url' => rtrim((string) config('app.url'), '/').'/webhooks/mercadopago',
            'back_urls' => [
                'success' => $backUrl,
                'pending' => $backUrl,
                'failure' => $backUrl,
            ],
            'payment_methods' => [
                'excluded_payment_types' => [
                    ['id' => 'ticket'],
                    ['id' => 'atm'],
                    ['id' => 'bank_transfer'],
                ],
            ],
            'expires' => true,
            'expiration_date_to' => now()->addDay()->toIso8601String(),
            'metadata' => [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
            ],
        ];

        if (str_starts_with($backUrl, 'https://')) {
            $payload['auto_return'] = 'approved';
        }

        $customer = $order->customer;
        if ($customer) {
            $payer = array_filter([
                'name' => $customer->first_name,
                'surname' => $customer->last_name,
                'email' => $customer->email,
            ]);

            $phone = preg_replace('/\D+/', '', (string) $order->phone);
            if (str_starts_with($phone, '51') && strlen($phone) > 9) {
                $phone = substr($phone, 2);
            }

            if ($phone !== '') {
                $payer['phone'] = ['area_code' => '51', 'number' => $phone];
            }

            if ($payer !== []) {
                $payload['payer'] = $payer;
            }
        }

        try {
            $preference = (new PreferenceClient())->create($payload);
        } catch (MPApiException $e) {
            Log::error('MercadoPago: error al crear la preferencia', [
                'order_id' => $order->id,
                'status' => $e->getStatusCode(),
                'body' => $e->getApiResponse()->getContent(),
            ]);

            throw $e;
        }

        if (! $preference->id) {
            throw new RuntimeException('Mercado Pago no devolvió el identificador de la preferencia.');
        }

        $payment->update([
            'provider' => self::PROVIDER,
            'external_reference' => (string) $order->id,
            'preference_id' => $preference->id,
        ]);

        $sandbox = config('services.mercadopago.mode') === 'sandbox';
        $url = $sandbox
            ? ($preference->sandbox_init_point ?: $preference->init_point)
            : ($preference->init_point ?: $preference->sandbox_init_point);

        if (! $url) {
            throw new RuntimeException('Mercado Pago no devolvió una URL de pago.');
        }

        return [
            'preference_id' => $preference->id,
            'init_point' => $url,
        ];
    }

    public function getPayment(int $paymentId): MercadoPagoPayment
    {
        $this->boot();

        return (new PaymentClient())->get($paymentId);
    }

    /**
     * Consulta los pagos reales del pedido en Mercado Pago y sincroniza el
     * estado local. Útil cuando el webhook no llegó o falló la firma.
     */
    public function syncFromProvider(Order $order): ?Payment
    {
        $this->boot();

        $search = (new PaymentClient())->search(new MPSearchRequest(20, 0, [
            'external_reference' => (string) $order->id,
            'sort' => 'date_created',
            'criteria' => 'desc',
        ]));

        $results = collect($search->results ?? [])
            ->sortByDesc(fn ($row) => $row->status === 'approved')
            ->values();

        foreach ($results as $row) {
            if (! $row->id) {
                continue;
            }

            try {
                $this->syncPayment($this->getPayment((int) $row->id));
            } catch (\Throwable $e) {
                Log::warning('MercadoPago: no se pudo sincronizar un pago al consultar el pedido', [
                    'order_id' => $order->id,
                    'payment_id' => $row->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $order->fresh()->payments()->first();
    }

    /**
     * Sincroniza el pago local con el estado real informado por Mercado Pago.
     * Es idempotente: el webhook y la vuelta al sitio pueden llamarlo varias veces.
     */
    public function syncPayment(MercadoPagoPayment $remote): ?Payment
    {
        $orderId = (int) $remote->external_reference;
        if ($orderId <= 0) {
            Log::warning('MercadoPago: pago sin external_reference', ['payment_id' => $remote->id]);

            return null;
        }

        $order = Order::with('payments')->find($orderId);
        if (! $order) {
            Log::warning('MercadoPago: pedido no encontrado', ['order_id' => $orderId, 'payment_id' => $remote->id]);

            return null;
        }

        $local = $order->payments->first();
        if (! $local) {
            Log::warning('MercadoPago: pago local no encontrado', ['order_id' => $orderId]);

            return null;
        }

        if ($remote->currency_id && $remote->currency_id !== 'PEN') {
            Log::warning('MercadoPago: moneda distinta a PEN', ['order_id' => $orderId, 'currency' => $remote->currency_id]);

            return null;
        }

        if (abs((float) $remote->transaction_amount - (float) $order->total) > 0.01) {
            Log::warning('MercadoPago: monto no coincide con el pedido', [
                'order_id' => $orderId,
                'expected' => (float) $order->total,
                'received' => (float) $remote->transaction_amount,
            ]);

            return null;
        }

        $status = $this->mapStatus($remote->status);
        if (! $status) {
            Log::info('MercadoPago: estado no manejado', ['order_id' => $orderId, 'status' => $remote->status]);

            return $local;
        }

        $incomingId = (string) $remote->id;

        if ($local->provider_payment_id
            && $local->provider_payment_id !== $incomingId
            && in_array($local->payment_status, ['APPROVED', 'REFUNDED'], true)) {
            Log::info('MercadoPago: intento de pago posterior ignorado', [
                'order_id' => $orderId,
                'approved_payment' => $local->provider_payment_id,
                'incoming_payment' => $incomingId,
            ]);

            return $local;
        }

        if ($local->payment_status === 'APPROVED' && in_array($status, ['PENDING', 'REJECTED'], true)) {
            return $local;
        }

        $snapshot = $this->snapshot($remote);

        [$synced, $statusChanged] = DB::transaction(function () use ($local, $order, $status, $incomingId, $snapshot, $remote) {
            $locked = Payment::lockForUpdate()->find($local->id);

            $previousStatus = $locked->payment_status;

            $attributes = [
                'provider' => self::PROVIDER,
                'external_reference' => (string) $order->id,
                'provider_payment_id' => $incomingId,
                'status_detail' => mb_substr((string) $remote->status_detail, 0, 100),
                'raw_payload' => $snapshot,
            ];

            if ($status === 'APPROVED') {
                $attributes['payment_status'] = 'APPROVED';
                $attributes['paid_at'] = $remote->date_approved
                    ? Carbon::parse($remote->date_approved)
                    : now();
            } elseif ($status === 'REFUNDED') {
                $attributes['payment_status'] = 'REFUNDED';
            } elseif ($status === 'REJECTED') {
                $attributes['payment_status'] = 'REJECTED';
                $attributes['paid_at'] = null;
            } else {
                $attributes['payment_status'] = 'PENDING';
            }

            $locked->update($attributes);

            $orderPaymentStatus = match ($status) {
                'APPROVED' => 'PAID',
                'REFUNDED' => 'REFUNDED',
                default => 'PENDING',
            };

            if ($order->payment_status !== $orderPaymentStatus) {
                $order->update(['payment_status' => $orderPaymentStatus]);
            }

            return [$locked->fresh(), $previousStatus !== $attributes['payment_status']];
        });

        if (! $statusChanged) {
            // El webhook, la vuelta al sitio y el polling pueden sincronizar el
            // mismo pago varias veces. Si el estado no cambió no se registra
            // otra actividad para no duplicar "Pago aprobado".
            return $synced;
        }

        if (in_array($status, ['APPROVED', 'REFUNDED', 'REJECTED'], true)) {
            AdminNotificationService::resolvePaymentNotifications($synced->id);
        }

        ActivityLogService::log('UPDATE', 'payments', $synced->id, [
            'provider' => self::PROVIDER,
            'actor_name' => 'Mercado Pago',
            'actor_type' => 'system',
            'provider_payment_id' => $incomingId,
            'payment_status' => $synced->payment_status,
            'order_number' => $order->order_number,
        ]);

        return $synced;
    }

    private function mapStatus(?string $status): ?string
    {
        return match ($status) {
            'approved' => 'APPROVED',
            'pending', 'in_process', 'authorized' => 'PENDING',
            'rejected', 'cancelled' => 'REJECTED',
            'refunded', 'charged_back' => 'REFUNDED',
            default => null,
        };
    }

    private function snapshot(MercadoPagoPayment $payment): array
    {
        return [
            'id' => $payment->id,
            'status' => $payment->status,
            'status_detail' => $payment->status_detail,
            'transaction_amount' => $payment->transaction_amount,
            'currency_id' => $payment->currency_id,
            'date_approved' => $payment->date_approved,
            'payment_method_id' => $payment->payment_method_id,
            'payment_type_id' => $payment->payment_type_id,
            'external_reference' => $payment->external_reference,
            'live_mode' => $payment->live_mode,
            'installments' => $payment->installments,
        ];
    }

    private function boot(): void
    {
        $token = config('services.mercadopago.access_token');

        if (blank($token)) {
            throw new RuntimeException(
                'Mercado Pago no está configurado. Agrega MERCADOPAGO_ACCESS_TOKEN en el archivo .env.'
            );
        }

        MercadoPagoConfig::setAccessToken($token);
    }
}
