<?php

namespace App\Services\Shop;

use App\Models\Customer;
use App\Models\CustomerCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

/**
 * Guarda el carrito de la tienda asociado a la cuenta del cliente.
 *
 * La sesión es del navegador y se limpia al cerrar sesión para que el
 * siguiente usuario no vea una compra ajena. Este servicio conserva el
 * carrito por cliente y lo restaura cuando vuelve a entrar.
 */
class CustomerCartService
{
    public function save(Customer $customer, array $cart, ?string $coupon = null): void
    {
        $coupon = $coupon !== null ? strtoupper(trim($coupon)) : '';

        CustomerCart::updateOrCreate(
            ['customer_id' => $customer->id],
            [
                'cart' => $cart !== [] ? $cart : null,
                'coupon' => $coupon !== '' ? $coupon : null,
            ]
        );
    }

    public function saveFromSession(Customer $customer): void
    {
        $this->save(
            $customer,
            (array) Session::get('cart', []),
            (string) Session::get('cart_coupon', '')
        );
    }

    /**
     * Restaura el carrito guardado y lo fusiona con el carrito de invitado
     * que el cliente pueda tener en esta sesión. Si un producto coincide,
     * se suman las cantidades; el resumen del carrito las ajusta al stock.
     */
    public function restore(Customer $customer, Request $request): void
    {
        $saved = CustomerCart::where('customer_id', $customer->id)->first();

        if (! $saved) {
            return;
        }

        $savedCart = is_array($saved->cart) ? $saved->cart : [];
        $session = $request->session();
        $current = (array) $session->get('cart', []);

        foreach ($savedCart as $key => $item) {
            if (isset($current[$key])) {
                $current[$key]['quantity'] = (int) ($current[$key]['quantity'] ?? 1)
                    + (int) ($item['quantity'] ?? 1);

                continue;
            }

            $current[$key] = $item;
        }

        if ($current !== []) {
            $session->put('cart', $current);
        }

        if (! $session->has('cart_coupon') && $saved->coupon) {
            $session->put('cart_coupon', $saved->coupon);
        }
    }

    public function clear(Customer $customer): void
    {
        CustomerCart::where('customer_id', $customer->id)->delete();
    }
}
