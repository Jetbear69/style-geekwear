<?php

namespace App\Services;

use App\Models\Order;

/**
 * Genera los enlaces de WhatsApp usados por el panel administrativo.
 *
 * Se usa el enlace público wa.me: abre la conversación del cliente con el
 * mensaje ya escrito. El envío final lo confirma el administrador desde su
 * propio WhatsApp, por lo que no se requiere la API de WhatsApp Business.
 */
class WhatsAppService
{
    /**
     * Enlace para avisar al cliente que su pedido llegó a la agencia.
     * Devuelve null cuando el pedido no tiene un teléfono utilizable.
     */
    public function pickupUrl(Order $order): ?string
    {
        $phone = $this->normalizePhone(
            $order->address?->phone ?: $order->customer?->phone
        );

        if ($phone === null) {
            return null;
        }

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($this->pickupMessage($order));
    }

    /**
     * Mensaje de recojo. El total no se incluye porque el pedido ya fue
     * cobrado y el cliente no debe pagar nada al recogerlo.
     */
    public function pickupMessage(Order $order): string
    {
        $name = trim((string) ($order->customer?->first_name ?? ''));
        $greeting = $name !== '' ? "Hola {$name}" : 'Hola';
        $agency = trim((string) ($order->address?->address_line ?? ''));

        $agencyLine = 'en la agencia Shalom';
        if ($agency !== '') {
            $agencyLine .= " ({$agency})";
        }

        return "{$greeting}, tu pedido {$order->order_number} ya está disponible para recojo\n"
            ."{$agencyLine}.\n\n"
            ."Puedes recogerlo presentando tu DNI.\n\n"
            .'Gracias por tu compra en Style Geek Wear.';
    }

    /**
     * Normaliza el teléfono peruano a formato internacional sin signos.
     * 987654321 -> 51987654321
     */
    private function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === null || $digits === '') {
            return null;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '51')) {
            return $digits;
        }

        if (strlen($digits) === 9) {
            return '51'.$digits;
        }

        // Números con otro formato (fijo o extranjero): se envían tal cual
        // solo si tienen longitud suficiente para ser marcables.
        return strlen($digits) >= 9 ? $digits : null;
    }
}
