<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MercadoPagoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use MercadoPago\Exceptions\InvalidWebhookSignatureException;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\Webhook\WebhookSignatureValidator;

class MercadoPagoController extends Controller
{
    public function __construct(private readonly MercadoPagoService $mercadoPago) {}

    /**
     * Vuelta desde Checkout Pro. Sincroniza el pago y muestra el resultado.
     */
    public function result(Request $request, Order $order)
    {
        $this->ensureOwner($order);

        $remotePaymentId = $request->query('payment_id') ?? $request->query('collection_id');

        try {
            if ($remotePaymentId) {
                $remote = $this->mercadoPago->getPayment((int) $remotePaymentId);
                $this->mercadoPago->syncPayment($remote);
            } else {
                $this->mercadoPago->syncFromProvider($order);
            }
        } catch (\Throwable $e) {
            Log::warning('MercadoPago: no se pudo sincronizar el pago al volver al sitio', [
                'order_id' => $order->id,
                'payment_id' => $remotePaymentId,
                'error' => $e->getMessage(),
            ]);
        }

        $order->refresh()->load('payments');
        $payment = $order->payments->first();

        return view('shop.checkout.mp-result', [
            'order' => $order,
            'payment' => $payment,
            'approved' => in_array($payment?->payment_status, ['APPROVED', 'PAID'], true),
            'rejected' => $payment?->payment_status === 'REJECTED',
            'retryable' => ! in_array($order->status, ['CANCEL', 'CANCELLED'], true)
                && ! in_array($payment?->payment_status, ['APPROVED', 'PAID', 'REFUNDED'], true),
        ]);
    }

    public function status(Order $order): JsonResponse
    {
        $this->ensureOwner($order);

        $order->load('payments');
        $payment = $order->payments->first();

        if ($payment && $payment->provider === 'MERCADOPAGO' && $payment->payment_status === 'PENDING') {
            if (Cache::add('mp-status-sync:'.$order->id, true, 10)) {
                try {
                    $this->mercadoPago->syncFromProvider($order);
                } catch (\Throwable $e) {
                    Log::warning('MercadoPago: no se pudo verificar el estado del pago', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                }

                $order->refresh()->load('payments');
                $payment = $order->payments->first();
            }
        }

        $approved = in_array($payment?->payment_status, ['APPROVED', 'PAID'], true)
            || $order->payment_status === 'PAID';

        return response()->json([
            'approved' => $approved,
            'rejected' => $payment?->payment_status === 'REJECTED',
            'payment_status' => $payment?->payment_status,
            'order_status' => $order->status,
            'result_url' => route('cart.mp.result', $order),
        ]);
    }

    /**
     * Regenera una preferencia para reintentar el pago de un pedido pendiente.
     */
    public function retry(Order $order): RedirectResponse
    {
        $this->ensureOwner($order);

        $payment = $order->payments()->first();

        if (! $payment || $payment->payment_method !== 'CARD') {
            return redirect()->route('shop.account.orders')
                ->withErrors(['payment' => 'Este pedido no usa pago con tarjeta.']);
        }

        if (in_array($payment->payment_status, ['APPROVED', 'PAID', 'REFUNDED'], true)) {
            return redirect()->route('cart.mp.result', $order)
                ->withErrors(['payment' => 'Este pedido ya está pagado.']);
        }

        if (in_array($order->status, ['CANCEL', 'CANCELLED'], true)) {
            return redirect()->route('shop.account.orders')
                ->withErrors(['payment' => 'El pedido fue cancelado y no se puede pagar.']);
        }

        try {
            $synced = $this->mercadoPago->syncFromProvider($order);

            if ($synced) {
                $payment = $synced;
            }
        } catch (\Throwable $e) {
            Log::warning('MercadoPago: no se pudo verificar el pago antes de reintentar', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }

        if (in_array($payment->payment_status, ['APPROVED', 'PAID', 'REFUNDED'], true)) {
            return redirect()->route('cart.mp.result', $order);
        }

        try {
            $preference = $this->mercadoPago->createPreference($order);

            return redirect()->away($preference['init_point']);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('cart.mp.result', $order)->withErrors([
                'payment' => 'No pudimos iniciar el pago con Mercado Pago. Inténtalo de nuevo en unos minutos.',
            ]);
        }
    }

    /**
     * Webhook IPN/Webhooks de Mercado Pago.
     */
    public function webhook(Request $request): JsonResponse
    {
        $type = $request->input('type') ?? $request->input('topic') ?? $request->query('type');
        $dataId = $request->input('data.id') ?? $request->query('data.id') ?? $request->query('id');

        if ($dataId === null || $dataId === '') {
            return response()->json(['ok' => true]);
        }

        if (! $this->validSignature($request, (string) $dataId)) {
            return response()->json(['error' => 'invalid signature'], 401);
        }

        if ($type && ! in_array($type, ['payment', 'merchant_order'], true)) {
            return response()->json(['ok' => true]);
        }

        if ($type === 'merchant_order') {
            return response()->json(['ok' => true]);
        }

        try {
            $remote = $this->mercadoPago->getPayment((int) $dataId);
            $this->mercadoPago->syncPayment($remote);
        } catch (MPApiException $e) {
            Log::warning('MercadoPago webhook: error de API', [
                'payment_id' => $dataId,
                'status' => $e->getStatusCode(),
                'body' => $e->getApiResponse()->getContent(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['ok' => true]);
    }

    private function validSignature(Request $request, string $dataId): bool
    {
        $secret = (string) config('services.mercadopago.webhook_secret');

        if ($secret === '') {
            if (app()->environment('local')) {
                Log::warning('MercadoPago webhook sin MERCADOPAGO_WEBHOOK_SECRET: firma no verificada (local).');

                return true;
            }

            Log::error('MercadoPago webhook sin MERCADOPAGO_WEBHOOK_SECRET configurado.');

            return false;
        }

        try {
            WebhookSignatureValidator::validate(
                $request->header('x-signature'),
                $request->header('x-request-id'),
                $dataId,
                $secret,
            );

            return true;
        } catch (InvalidWebhookSignatureException $e) {
            Log::warning('MercadoPago webhook: firma invA�lida', [
                'reason' => $e->getReason(),
                'request_id' => $request->header('x-request-id'),
                'payment_id' => $dataId,
                'signature' => $request->header('x-signature'),
                'timestamp' => $e->getTimestamp(),
            ]);

            return false;
        }
    }

    private function ensureOwner(Order $order): void
    {
        abort_unless((int) $order->customer_id === (int) auth('customer')->id(), 404);
    }
}
