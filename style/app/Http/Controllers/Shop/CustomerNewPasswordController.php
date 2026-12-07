<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class CustomerNewPasswordController extends Controller
{
    /**
     * Formulario para escribir la nueva contraseña (desde el enlace del correo).
     */
    public function create(Request $request): View
    {
        // Cierra solo la sesión del cliente (la del admin, si existe, se
        // conserva) y renueva el ID de sesión por seguridad.
        Auth::guard('customer')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return view('shop.account.reset-password', ['request' => $request]);
    }

    /**
     * Aplica el restablecimiento con el broker de clientes.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            // Misma política que el registro de la tienda.
            'password' => ['required', 'string', 'confirmed', Rules\Password::min(8)->letters()->numbers()],
        ], [
            'token.required' => 'El enlace de restablecimiento no es válido. Solicita uno nuevo.',
            'email.required' => 'Falta el correo de tu cuenta. Vuelve a solicitar el enlace.',
            'email.email' => 'El enlace no es válido. Vuelve a solicitar el restablecimiento.',
            'password.required' => 'Escribe tu nueva contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
            'password.letters' => 'La contraseña debe contener al menos una letra.',
            'password.numbers' => 'La contraseña debe contener al menos un número.',
            'password.mixed' => 'La contraseña debe tener al menos una mayúscula y una minúscula.',
            'password.symbols' => 'La contraseña debe contener al menos un símbolo.',
        ]);

        $status = Password::broker('customers')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Customer $customer) use ($request) {
                $customer->forceFill([
                    'password' => Hash::make($request->input('password')),
                    'remember_token' => Str::random(60),
                    // A partir de aquí el cliente sí debe confirmar su
                    // contraseña actual para cambiarla desde Configuración.
                    'password_set_at' => now(),
                ])->save();

                event(new PasswordReset($customer));
            }
        );

        return $status == Password::PASSWORD_RESET
            ? redirect()->route('shop.account.login')->with('status', 'Contraseña restablecida. Ya puedes iniciar sesión.')
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
    }
}
