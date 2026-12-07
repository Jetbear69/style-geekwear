<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class CustomerPasswordResetLinkController extends Controller
{
    /**
     * Formulario "olvidé mi contraseña" para clientes de la tienda.
     */
    public function create(): View
    {
        return view('shop.account.forgot-password');
    }

    /**
     * Envía el enlace de restablecimiento con el broker de clientes.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:150'],
        ], [
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'Ingresa un correo válido, ej. tucorreo@email.com.',
        ]);

        // Broker propio de clientes (tabla separada de la de admin).
        // Mensaje neutro a propósito: no revela si el correo está registrado
        // (evita enumeración de cuentas). La propia página ya indica que se
        // enviará el enlace, así que no se muestra aviso adicional.
        Password::broker('customers')->sendResetLink($request->only('email'));

        return back();
    }
}
