<?php

namespace App\Services\Shop;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerAuthService
{
    public function __construct(
        private readonly CustomerCartService $cartService
    ) {}

    /**
     * Intenta autenticar al cliente de la tienda con el guard customer.
     * Separa la sesión de clientes (tienda) de la de usuarios (admin).
     */
    public function login(string $email, string $password, bool $remember = false): bool
    {
        $authenticated = Auth::guard('customer')->attempt(
            ['email' => $email, 'password' => $password, 'status' => 'ACTIVE'],
            $remember
        );

        if ($authenticated) {
            $this->restoreCart(request());
        }

        return $authenticated;
    }

    public function logout(Request $request): void
    {
        // Guardamos el carrito en la cuenta antes de limpiar la sesión:
        // así el cliente lo recupera al volver a entrar, pero el siguiente
        // usuario del mismo navegador no ve una compra ajena.
        $customer = Auth::guard('customer')->user();

        if ($customer instanceof Customer) {
            $this->cartService->saveFromSession($customer);
        }

        Auth::guard('customer')->logout();

        $request->session()->forget([
            'cart',
            'cart_coupon',
            'cart_stock_notice',
            'cart_warning',
        ]);

        // La sesión también puede tener al admin logueado (guard web):
        // regeneramos para cerrar solo la cuenta de la tienda sin sacar
        // al administrador de su panel.
        $request->session()->regenerate();
        $request->session()->regenerateToken();
    }

    /**
     * Devuelve a la sesión el carrito guardado del cliente autenticado.
     */
    public function restoreCart(Request $request): void
    {
        $customer = Auth::guard('customer')->user();

        if ($customer instanceof Customer) {
            $this->cartService->restore($customer, $request);

            // Guardar también el resultado de la fusión (carrito guardado +
            // carrito de invitado) para que quede asociado a la cuenta.
            $this->cartService->saveFromSession($customer);
        }
    }

    /**
     * Guarda el carrito actual en la cuenta (p. ej. tras registrarse o
     * modificar el carrito estando autenticado).
     */
    public function syncCart(): void
    {
        $customer = Auth::guard('customer')->user();

        if ($customer instanceof Customer) {
            $this->cartService->saveFromSession($customer);
        }
    }

    /**
     * Destino post-login: checkout si viene de compra, si no inicio.
     * Nunca redirige a rutas del panel admin aunque queden guardadas
     * en url.intended (p. ej. tras visitar /admin sin sesión).
     */
    public function redirectTarget(Request $request): string
    {
        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && $intended !== '') {
            $path = parse_url($intended, PHP_URL_PATH) ?: '/';

            if (! str_starts_with($path, '/admin')) {
                return $intended;
            }
        }

        return route('shop.home');
    }
}
